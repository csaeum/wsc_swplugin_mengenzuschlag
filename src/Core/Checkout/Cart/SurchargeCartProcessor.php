<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_mengenzuschlag.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSC_SWPlugin_MengenZuschlag\Core\Checkout\Cart;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartDataCollectorInterface;
use Shopware\Core\Checkout\Cart\CartProcessorInterface;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType\SurchargeTypeEntity;
use WSC\WSC_SWPlugin_MengenZuschlag\Service\SurchargeService;

/**
 * Cart-Processor der Mengenbereichs-Zuschläge: hinzufügen, aktualisieren, entfernen.
 */
class SurchargeCartProcessor implements CartProcessorInterface, CartDataCollectorInterface
{
    private const CONFIG_PREFIX = 'WSC_SWPlugin_MengenZuschlag.config.';
    private const DATA_KEY_TYPES = 'wsc-surcharge-types';
    private const DATA_KEY_PRODUCTS = 'wsc-surcharge-products';

    public function __construct(
        private readonly SurchargeService $surchargeService,
        private readonly SurchargeLineItemFactory $lineItemFactory,
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    /**
     * Datensammlung für die Warenkorb-Verarbeitung (CartDataCollectorInterface).
     * Lädt Zuschlagstypen und Produkte einmalig und legt sie in der CartDataCollection ab,
     * sodass wiederholte Neuberechnungs-Durchläufe sie wiederverwenden (keine DB-Last in process()).
     */
    public function collect(
        CartDataCollection $data,
        Cart $original,
        SalesChannelContext $context,
        CartBehavior $behavior
    ): void {
        if (!$data->has(self::DATA_KEY_TYPES)) {
            $data->set(self::DATA_KEY_TYPES, $this->surchargeService->loadEnabledSurchargeTypes($context));
        }

        if (!$data->has(self::DATA_KEY_PRODUCTS)) {
            $data->set(self::DATA_KEY_PRODUCTS, $this->surchargeService->loadCartProducts($original, $context));
        }
    }

    /**
     * Warenkorb verarbeiten: Bereichs-Zuschläge hinzufügen, aktualisieren oder entfernen.
     */
    public function process(
        CartDataCollection $data,
        Cart $original,
        Cart $toCalculate,
        SalesChannelContext $context,
        CartBehavior $behavior
    ): void {
        $debugMode = (bool) $this->systemConfigService->get(
            self::CONFIG_PREFIX . 'debugMode',
            $context->getSalesChannelId()
        );

        try {
            /** @var array<SurchargeTypeEntity> $surchargeTypes */
            $surchargeTypes = $data->get(self::DATA_KEY_TYPES) ?? [];
            /** @var array<string, ProductEntity> $productsById */
            $productsById = $data->get(self::DATA_KEY_PRODUCTS) ?? [];

            $surcharges = $this->surchargeService->calculateSurcharges($toCalculate, $surchargeTypes, $productsById);
            $existingSurcharges = $this->getExistingSurcharges($toCalculate);

            if ($debugMode) {
                error_log(sprintf(
                    '[WSC MengenZuschlag] Cart "%s": %d surcharge type(s) applicable, %d existing line item(s)',
                    $toCalculate->getToken(),
                    count($surcharges),
                    count($existingSurcharges)
                ));
            }

            // Veraltete Zuschläge entfernen
            foreach ($existingSurcharges as $lineItemId => $lineItem) {
                $payload = $lineItem->getPayload();
                $typeId = $payload['typeId'] ?? null;
                $rangeType = $payload['rangeType'] ?? null;

                $stillNeeded = isset($surcharges[$typeId])
                    && (($rangeType === 'gross' && $surcharges[$typeId]['grossCount'] > 0)
                        || ($rangeType === 'small' && $surcharges[$typeId]['smallCount'] > 0));

                if (!$stillNeeded) {
                    if ($debugMode) {
                        error_log(sprintf('[WSC MengenZuschlag] Removing obsolete line item "%s"', $lineItemId));
                    }
                    $toCalculate->remove($lineItemId);
                }
            }

            // Zuschläge hinzufügen oder aktualisieren
            foreach ($surcharges as $typeId => $surchargeData) {
                if ($debugMode) {
                    error_log(sprintf(
                        '[WSC MengenZuschlag] Type "%s": %dx gross (%.2f €), %dx klein (%.2f €)',
                        $surchargeData['typeName'],
                        $surchargeData['grossCount'],
                        $surchargeData['grossAmount'],
                        $surchargeData['smallCount'],
                        $surchargeData['smallAmount']
                    ));
                }

                $this->syncPalletLineItem(
                    $toCalculate,
                    SurchargeLineItemFactory::getGrossLineItemId($typeId),
                    $surchargeData['grossCount'],
                    fn () => $this->lineItemFactory->createGrossSurcharge(
                        $typeId,
                        $surchargeData['typeName'],
                        $surchargeData['grossAmount'],
                        $surchargeData['grossCount'],
                        $surchargeData['customerDescription'],
                        $context,
                        $surchargeData['taxId'],
                        $surchargeData['icon']
                    ),
                    $existingSurcharges
                );

                $this->syncPalletLineItem(
                    $toCalculate,
                    SurchargeLineItemFactory::getSmallLineItemId($typeId),
                    $surchargeData['smallCount'],
                    fn () => $this->lineItemFactory->createSmallSurcharge(
                        $typeId,
                        $surchargeData['typeName'],
                        $surchargeData['smallAmount'],
                        $surchargeData['smallCount'],
                        $surchargeData['customerDescription'],
                        $context,
                        $surchargeData['taxId'],
                        $surchargeData['icon']
                    ),
                    $existingSurcharges
                );
            }
        } catch (\Exception $e) {
            error_log(sprintf(
                '[WSC MengenZuschlag] Error: %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));
        }
    }

    /**
     * Synchronisiert ein einzelnes Bereichs-Zuschlags-Line-Item.
     *
     * @param array<string, LineItem> $existingSurcharges
     */
    private function syncPalletLineItem(
        Cart $cart,
        string $lineItemId,
        int $quantity,
        \Closure $factory,
        array $existingSurcharges
    ): void {
        if ($quantity <= 0) {
            return;
        }

        if (isset($existingSurcharges[$lineItemId]) && $existingSurcharges[$lineItemId]->getQuantity() === $quantity) {
            return;
        }

        if ($cart->has($lineItemId)) {
            $cart->remove($lineItemId);
        }

        $cart->add($factory());
    }

    /**
     * Alle bestehenden WSC-Zuschlag-Line-Items aus dem Warenkorb ermitteln
     *
     * @return array<string, LineItem>
     */
    private function getExistingSurcharges(Cart $cart): array
    {
        $surcharges = [];

        foreach ($cart->getLineItems() as $lineItem) {
            if (SurchargeLineItemFactory::isSurchargeLineItem($lineItem)) {
                $surcharges[$lineItem->getId()] = $lineItem;
            }
        }

        return $surcharges;
    }
}
