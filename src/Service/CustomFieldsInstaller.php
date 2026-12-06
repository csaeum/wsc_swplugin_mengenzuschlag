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

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\CustomField\CustomFieldTypes;

class CustomFieldsInstaller
{
    private const CUSTOM_FIELDSET_NAME = 'wsc_mengen_zuschlag_set';
    private const LEGACY_CUSTOM_FIELD_NAMES = ['wsc_surcharge_min_quantity'];

    private const CUSTOM_FIELDSET = [
        'name' => self::CUSTOM_FIELDSET_NAME,
        'config' => [
            'label' => [
                'en-GB' => 'Quantity Surcharge Settings',
                'de-DE' => 'Mengen-Zuschlag Einstellungen',
                Defaults::LANGUAGE_SYSTEM => 'Quantity Surcharge Settings',
            ],
        ],
        'customFields' => [
            [
                'name' => 'wsc_items_per_small_quantity',
                'type' => CustomFieldTypes::INT,
                'config' => [
                    'label' => [
                        'en-GB' => 'Items per Small Quantity',
                        'de-DE' => 'Artikel pro kleine Menge',
                        Defaults::LANGUAGE_SYSTEM => 'Items per Small Quantity',
                    ],
                    'customFieldPosition' => 1,
                    'componentName' => 'sw-field',
                    'customFieldType' => 'number',
                    'numberType' => 'int',
                    'min' => 0,
                    'helpText' => [
                        'en-GB' => 'How many items make up one small quantity unit (0 = no small quantity surcharge)',
                        'de-DE' => 'Wie viele Artikel ergeben eine kleine Menge (0 = kein Zuschlag für kleine Menge)',
                        Defaults::LANGUAGE_SYSTEM => 'How many items make up one small quantity unit (0 = no small quantity surcharge)',
                    ],
                ],
            ],
            [
                'name' => 'wsc_items_per_large_quantity',
                'type' => CustomFieldTypes::INT,
                'config' => [
                    'label' => [
                        'en-GB' => 'Items per Large Quantity',
                        'de-DE' => 'Artikel pro große Menge',
                        Defaults::LANGUAGE_SYSTEM => 'Items per Large Quantity',
                    ],
                    'customFieldPosition' => 2,
                    'componentName' => 'sw-field',
                    'customFieldType' => 'number',
                    'numberType' => 'int',
                    'min' => 0,
                    'helpText' => [
                        'en-GB' => 'How many items make up one large quantity unit (0 = no large quantity surcharge)',
                        'de-DE' => 'Wie viele Artikel ergeben eine große Menge (0 = kein Zuschlag für große Menge)',
                        Defaults::LANGUAGE_SYSTEM => 'How many items make up one large quantity unit (0 = no large quantity surcharge)',
                    ],
                ],
            ],
        ],
    ];

    /**
     * @param EntityRepository<EntityCollection<Entity>> $customFieldSetRepository
     * @param EntityRepository<EntityCollection<Entity>> $customFieldSetRelationRepository
     * @param EntityRepository<EntityCollection<Entity>> $customFieldRepository
     */
    public function __construct(
        private readonly EntityRepository $customFieldSetRepository,
        private readonly EntityRepository $customFieldSetRelationRepository,
        private readonly EntityRepository $customFieldRepository
    ) {
    }

    /**
     * Custom Fields installieren oder aktualisieren (kein Duplikat-Anlegen)
     */
    public function install(Context $context): void
    {
        $existingSetId = $this->getCustomFieldSetId($context);

        $customFieldSet = self::CUSTOM_FIELDSET;

        if ($existingSetId !== null) {
            $customFieldSet['id'] = $existingSetId;

            foreach ($customFieldSet['customFields'] as $index => $customField) {
                $existingFieldId = $this->getCustomFieldId($context, $customField['name']);
                if ($existingFieldId !== null) {
                    $customFieldSet['customFields'][$index]['id'] = $existingFieldId;
                }
            }
        }

        $this->customFieldSetRepository->upsert([$customFieldSet], $context);
        $this->removeLegacyCustomFields($context);
    }

    /**
     * Verknüpfung mit der Produkt-Entity herstellen
     */
    public function addRelations(Context $context): void
    {
        $customFieldSetIds = $this->getCustomFieldSetIds($context);

        if (empty($customFieldSetIds)) {
            return;
        }

        $existingRelations = $this->getExistingRelations($context, $customFieldSetIds);

        $relationsToUpsert = [];

        foreach ($customFieldSetIds as $customFieldSetId) {
            if (!isset($existingRelations[$customFieldSetId])) {
                $relationsToUpsert[] = [
                    'customFieldSetId' => $customFieldSetId,
                    'entityName' => 'product',
                ];
            }
        }

        if (!empty($relationsToUpsert)) {
            $this->customFieldSetRelationRepository->upsert($relationsToUpsert, $context);
        }
    }

    /**
     * Gibt die ID des Custom Field Sets zurück, sofern vorhanden
     */
    private function getCustomFieldSetId(Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('name', self::CUSTOM_FIELDSET_NAME));

        $result = $this->customFieldSetRepository->searchIds($criteria, $context);
        $ids = $result->getIds();

        return $ids[0] ?? null;
    }

    /**
     * Gibt die ID eines Custom Fields anhand des Namens zurück
     */
    private function getCustomFieldId(Context $context, string $fieldName): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('name', $fieldName));

        $result = $this->customFieldRepository->searchIds($criteria, $context);
        $ids = $result->getIds();

        return $ids[0] ?? null;
    }

    /**
     * Gibt alle IDs des Custom Field Sets zurück
     *
     * @return list<string>
     */
    private function getCustomFieldSetIds(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('name', self::CUSTOM_FIELDSET_NAME));

        return $this->customFieldSetRepository->searchIds($criteria, $context)->getIds();
    }

    /**
     * Gibt bestehende Verknüpfungen für die Custom Field Sets zurück
     *
     * @param array<string> $customFieldSetIds
     * @return array<string, string>
     */
    private function getExistingRelations(Context $context, array $customFieldSetIds): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('entityName', 'product'));

        $result = $this->customFieldSetRelationRepository->search($criteria, $context);

        $existingRelations = [];
        foreach ($result as $relation) {
            $customFieldSetId = $relation->get('customFieldSetId');
            if (in_array($customFieldSetId, $customFieldSetIds, true)) {
                $existingRelations[$customFieldSetId] = $customFieldSetId;
            }
        }

        return $existingRelations;
    }

    private function removeLegacyCustomFields(Context $context): void
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('name', self::LEGACY_CUSTOM_FIELD_NAMES));

        $legacyIds = $this->customFieldRepository->searchIds($criteria, $context)->getIds();
        if ($legacyIds === []) {
            return;
        }

        $this->customFieldRepository->delete(
            array_map(static fn (string $id): array => ['id' => $id], $legacyIds),
            $context
        );
    }
}
