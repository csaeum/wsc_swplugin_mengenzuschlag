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

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRule;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * Factory für Zuschlag-Line-Items im Warenkorb (gross und klein)
 */
class SurchargeLineItemFactory
{
    public const LINE_ITEM_TYPE = 'wsc_surcharge';
    private const ID_PREFIX = 'wsc-surcharge-';

    public function __construct(
        private readonly QuantityPriceCalculator $priceCalculator
    ) {
    }

    /**
     * Erstellt ein Zuschlag-Line-Item für den grossen Bereich.
     */
    public function createGrossSurcharge(
        string $typeId,
        string $typeName,
        float $amount,
        int $quantity,
        ?string $customerDescription,
        SalesChannelContext $context,
        ?string $taxId,
        ?MediaEntity $icon
    ): LineItem {
        return $this->create(
            self::ID_PREFIX . $typeId . '-large',
            $this->resolveLabel($typeName, $customerDescription),
            $amount,
            $quantity,
            $typeId,
            'gross',
            $customerDescription,
            $context,
            $taxId,
            $icon
        );
    }

    /**
     * Erstellt ein Zuschlag-Line-Item für den kleinen Bereich.
     */
    public function createSmallSurcharge(
        string $typeId,
        string $typeName,
        float $amount,
        int $quantity,
        ?string $customerDescription,
        SalesChannelContext $context,
        ?string $taxId,
        ?MediaEntity $icon
    ): LineItem {
        return $this->create(
            self::ID_PREFIX . $typeId . '-small',
            $this->resolveLabel($typeName, $customerDescription),
            $amount,
            $quantity,
            $typeId,
            'small',
            $customerDescription,
            $context,
            $taxId,
            $icon
        );
    }

    /**
     * Gibt die Line-Item-ID für den grossen Bereich eines Typs zurück.
     */
    public static function getGrossLineItemId(string $typeId): string
    {
        return self::ID_PREFIX . $typeId . '-large';
    }

    /**
     * Gibt die Line-Item-ID für den kleinen Bereich eines Typs zurück.
     */
    public static function getSmallLineItemId(string $typeId): string
    {
        return self::ID_PREFIX . $typeId . '-small';
    }

    /**
     * Prüft ob ein Line-Item ein WSC-Zuschlag ist
     */
    public static function isSurchargeLineItem(LineItem $lineItem): bool
    {
        return $lineItem->getType() === self::LINE_ITEM_TYPE;
    }

    /**
     * Erstellt ein Zuschlag-Line-Item mit kontextkorrekten Preisen
     */
    private function create(
        string $lineItemId,
        string $label,
        float $amount,
        int $quantity,
        string $typeId,
        string $rangeType,
        ?string $customerDescription,
        SalesChannelContext $context,
        ?string $taxId,
        ?MediaEntity $icon
    ): LineItem {
        $lineItem = new LineItem($lineItemId, self::LINE_ITEM_TYPE, null, $quantity);
        $lineItem->setLabel($label);
        $lineItem->setRemovable(false);
        $lineItem->setStackable(false);
        $lineItem->setGood(false);
        $lineItem->setCover($icon);

        $taxRules = $this->resolveTaxRules($taxId, $context);
        $definition = new QuantityPriceDefinition($amount, $taxRules, $quantity);
        $calculatedPrice = $this->priceCalculator->calculate($definition, $context);

        $lineItem->setPrice($calculatedPrice);
        $lineItem->setPriceDefinition($definition);

        $lineItem->setPayload([
            'typeId' => $typeId,
            'rangeType' => $rangeType,
            'customerDescription' => $customerDescription,
            'isSurcharge' => true,
        ]);

        return $lineItem;
    }

    /**
     * Ermittelt die Steuerregeln für den konfigurierten Tax-Eintrag des Zuschlagstyps.
     * Fallback: erster verfügbarer Steuersatz im Sales-Channel-Kontext.
     */
    private function resolveTaxRules(
        ?string $taxId,
        SalesChannelContext $context
    ): TaxRuleCollection {
        if ($taxId !== null) {
            try {
                return $context->buildTaxRules($taxId);
            } catch (\Throwable) {
                // Tax-ID not found in context – fall through to fallback
            }
        }

        // Fallback: use first available tax in context
        $firstTax = $context->getTaxRules()->first();
        if ($firstTax !== null) {
            return $context->buildTaxRules($firstTax->getId());
        }

        // Last resort: 19% if no tax is configured at all
        return new TaxRuleCollection([
            new TaxRule(19.0, 100),
        ]);
    }

    private function resolveLabel(string $typeName, ?string $customerDescription): string
    {
        if ($customerDescription !== null && trim($customerDescription) !== '') {
            return $customerDescription;
        }

        return $typeName;
    }
}
