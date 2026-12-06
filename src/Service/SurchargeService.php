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

namespace WSC\WSC_SWPlugin_MengenZuschlag\Service;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType\SurchargeTypeEntity;

/**
 * Service zur Berechnung von Zuschlägen basierend auf Mengenbereichen und Tags
 */
class SurchargeService
{
    /**
     * @param EntityRepository<EntityCollection<Entity>> $surchargeTypeRepository
     * @param EntityRepository<EntityCollection<Entity>> $productRepository
     */
    public function __construct(
        private readonly EntityRepository $surchargeTypeRepository,
        private readonly EntityRepository $productRepository
    ) {
    }

    /**
     * Berechnet alle anzuwendenden Zuschläge für den aktuellen Warenkorb.
     * Reine Berechnung – Zuschlagstypen und Produkte werden vorgeladen übergeben
     * (siehe SurchargeCartProcessor::collect()).
     *
     * @param array<SurchargeTypeEntity> $surchargeTypes
     * @param array<string, ProductEntity> $productsById
     * @return array<string, array{
     *     typeId: string,
     *     typeName: string,
     *     customerDescription: string|null,
     *     taxId: string|null,
     *     icon: MediaEntity|null,
     *     grossCount: int,
     *     smallCount: int,
     *     grossAmount: float,
     *     smallAmount: float
     * }>
     */
    public function calculateSurcharges(Cart $cart, array $surchargeTypes, array $productsById): array
    {
        $surcharges = [];

        foreach ($surchargeTypes as $type) {
            $rangeCounts = $this->calculateRangeCountsForType($cart, $type, $productsById);

            if ($rangeCounts['gross'] === 0 && $rangeCounts['small'] === 0) {
                continue;
            }

            $surcharges[$type->getId()] = [
                'typeId' => $type->getId(),
                'typeName' => $type->getName(),
                'customerDescription' => $type->getCustomerDescription(),
                'taxId' => $type->getTaxId(),
                'icon' => $type->getIcon(),
                'grossCount' => $rangeCounts['gross'],
                'smallCount' => $rangeCounts['small'],
                'grossAmount' => $type->getLargeQuantityAmount(),
                'smallAmount' => $type->getSmallQuantityAmount(),
            ];
        }

        return $surcharges;
    }

    /**
     * Berechnet gross/klein für alle Produkte mit dem Tag des Typs.
     *
     * @param array<string, ProductEntity> $productsById
     * @return array{gross: int, small: int}
     */
    private function calculateRangeCountsForType(Cart $cart, SurchargeTypeEntity $type, array $productsById): array
    {
        if ($type->isApplyOncePerCart()) {
            return $this->calculateSingleSmallSurchargeForType($cart, $type, $productsById);
        }

        $totalGrossCount = 0;
        $totalSmallCount = 0;

        foreach ($this->aggregateQuantitiesByProduct($cart, $type, $productsById) as $productId => $quantity) {
            $customFields = $productsById[$productId]->getCustomFields() ?? [];
            $grossThreshold = (int) ($customFields['wsc_items_per_large_quantity'] ?? 0);
            $smallThreshold = (int) ($customFields['wsc_items_per_small_quantity'] ?? 0);

            // Mindestens eine Mengen-Stufe muss definiert sein.
            if ($grossThreshold <= 0 && $smallThreshold <= 0) {
                continue;
            }

            $counts = $this->splitQuantityIntoRanges($quantity, $grossThreshold, $smallThreshold);

            $totalGrossCount += $counts['gross'];
            $totalSmallCount += $counts['small'];
        }

        return ['gross' => $totalGrossCount, 'small' => $totalSmallCount];
    }

    /**
     * Bei "nur 1x pro Warenkorb": genau 1 kleiner Zuschlag,
     * sobald mindestens ein passender Artikel den kleinen Schwellwert erreicht.
     *
     * @param array<string, ProductEntity> $productsById
     * @return array{gross: int, small: int}
     */
    private function calculateSingleSmallSurchargeForType(Cart $cart, SurchargeTypeEntity $type, array $productsById): array
    {
        foreach ($this->aggregateQuantitiesByProduct($cart, $type, $productsById) as $productId => $quantity) {
            $customFields = $productsById[$productId]->getCustomFields() ?? [];
            $smallThreshold = (int) ($customFields['wsc_items_per_small_quantity'] ?? 0);
            $grossThreshold = (int) ($customFields['wsc_items_per_large_quantity'] ?? 0);

            // Schwellwert bevorzugt aus der kleinen Menge, sonst aus der großen Menge.
            $threshold = $smallThreshold > 0 ? $smallThreshold : $grossThreshold;

            if ($threshold > 0 && $quantity >= $threshold) {
                return ['gross' => 0, 'small' => 1];
            }
        }

        return ['gross' => 0, 'small' => 0];
    }

    /**
     * Summiert die Bestellmengen je Produkt über alle Warenkorb-Zeilen, die den Tag des
     * Zuschlagstyps tragen. Dasselbe Produkt zählt so auch dann zusammen, wenn es in
     * mehreren Zeilen mit unterschiedlichen Mengen liegt.
     *
     * @param array<string, ProductEntity> $productsById
     * @return array<string, int> Produkt-ID => Gesamtmenge
     */
    private function aggregateQuantitiesByProduct(Cart $cart, SurchargeTypeEntity $type, array $productsById): array
    {
        $quantities = [];
        $productLineItems = $cart->getLineItems()->filterType(LineItem::PRODUCT_LINE_ITEM_TYPE);

        foreach ($productLineItems as $lineItem) {
            $productId = $lineItem->getReferencedId();

            if ($productId === null || !isset($productsById[$productId])) {
                continue;
            }

            if (!$this->hasTag($productsById[$productId], $type->getTagName())) {
                continue;
            }

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $lineItem->getQuantity();
        }

        return $quantities;
    }

    /**
     * Verteilt eine Bestellmenge auf große und kleine Mengen-Einheiten.
     * Jede Stufe funktioniert unabhängig: Es genügt, wenn nur eine der beiden Mengen
     * (groß oder klein) definiert ist.
     *
     * - Beide definiert: volle große Einheiten, der Rest wird stets auf die nächste
     *   kleine Menge aufgerundet.
     * - Nur eine Stufe definiert: auf volle Einheiten dieser Stufe aufgerundet.
     *
     * @return array{gross: int, small: int}
     */
    private function splitQuantityIntoRanges(int $quantity, int $grossThreshold, int $smallThreshold): array
    {
        if ($quantity <= 0) {
            return ['gross' => 0, 'small' => 0];
        }

        if ($grossThreshold > 0 && $smallThreshold > 0) {
            $grossCount = intdiv($quantity, $grossThreshold);
            $remainder = $quantity % $grossThreshold;
            $smallCount = $remainder > 0 ? $this->divideRoundingUp($remainder, $smallThreshold) : 0;

            return ['gross' => $grossCount, 'small' => $smallCount];
        }

        if ($grossThreshold > 0) {
            return ['gross' => $this->divideRoundingUp($quantity, $grossThreshold), 'small' => 0];
        }

        if ($smallThreshold > 0) {
            return ['gross' => 0, 'small' => $this->divideRoundingUp($quantity, $smallThreshold)];
        }

        return ['gross' => 0, 'small' => 0];
    }

    /**
     * Ganzzahlige Division mit Aufrundung (jeder angefangene Rest zählt als volle Einheit).
     */
    private function divideRoundingUp(int $quantity, int $threshold): int
    {
        return intdiv($quantity + $threshold - 1, $threshold);
    }

    /**
     * Lädt alle aktiven Zuschlagstypen (inkl. Steuer) aus der Datenbank.
     *
     * @return array<SurchargeTypeEntity>
     */
    public function loadEnabledSurchargeTypes(SalesChannelContext $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('enabled', true));
        $criteria->addAssociation('tax');
        $criteria->addAssociation('icon');

        $result = $this->surchargeTypeRepository->search($criteria, $context->getContext());

        $types = [];
        foreach ($result as $type) {
            if ($type instanceof SurchargeTypeEntity) {
                $types[] = $type;
            }
        }

        return $types;
    }

    /**
     * Prüft ob ein Produkt einen bestimmten Tag hat
     */
    private function hasTag(ProductEntity $product, string $tagName): bool
    {
        $tags = $product->getTags();

        if ($tags === null) {
            return false;
        }

        foreach ($tags as $tag) {
            if ($tag->getName() === $tagName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sammelt die Produkt-IDs aller Produkt-Line-Items und lädt die Produkte einmalig.
     *
     * @return array<string, ProductEntity>
     */
    public function loadCartProducts(Cart $cart, SalesChannelContext $context): array
    {
        $productLineItems = $cart->getLineItems()->filterType(LineItem::PRODUCT_LINE_ITEM_TYPE);

        $productIds = array_values(array_filter(array_map(
            static fn (LineItem $lineItem): ?string => $lineItem->getReferencedId(),
            $productLineItems->getElements()
        )));

        return $this->getProductsByIds($productIds, $context);
    }

    /**
     * Lädt mehrere Produkte mit Tags und Custom Fields in einem Query.
     *
     * @param list<string> $productIds
     * @return array<string, ProductEntity>
     */
    private function getProductsByIds(array $productIds, SalesChannelContext $context): array
    {
        if ($productIds === []) {
            return [];
        }

        $criteria = new Criteria($productIds);
        $criteria->addAssociation('tags');

        // Die Mengenschwellen liegen in den (technisch übersetzbaren) Custom Fields, sollen aber
        // sprachneutral gelten. Deshalb die Produkte im Kontext der System-Standardsprache laden,
        // damit die in der Standardsprache gepflegten Werte unabhängig von der Storefront-Sprache
        // greifen. Tags sind sprachneutral und davon nicht betroffen.
        $result = $this->productRepository->search($criteria, $this->createSystemLanguageContext($context));

        $products = [];
        foreach ($result as $id => $product) {
            if ($product instanceof ProductEntity) {
                $products[$id] = $product;
            }
        }

        return $products;
    }

    /**
     * Erzeugt eine Kopie des aktuellen Kontexts, die ausschließlich die System-Standardsprache
     * verwendet. Alle übrigen Einstellungen (Quelle, Regeln, Währung, Version, Steuerzustand,
     * Rundung) bleiben erhalten – nur die Sprachkette wird auf die Standardsprache gesetzt.
     */
    private function createSystemLanguageContext(SalesChannelContext $context): Context
    {
        $baseContext = $context->getContext();

        return new Context(
            $baseContext->getSource(),
            $baseContext->getRuleIds(),
            $baseContext->getCurrencyId(),
            [Defaults::LANGUAGE_SYSTEM],
            $baseContext->getVersionId(),
            $baseContext->getCurrencyFactor(),
            $baseContext->considerInheritance(),
            $baseContext->getTaxState(),
            $baseContext->getRounding()
        );
    }
}
