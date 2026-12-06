<?php

declare(strict_types=1);

namespace WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType;

use Shopware\Core\Framework\DataAbstractionLayer\EntityTranslationDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class SurchargeTypeTranslationDefinition extends EntityTranslationDefinition
{
    public const ENTITY_NAME = 'wsc_surcharge_type_translation';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return SurchargeTypeTranslationEntity::class;
    }

    public function getParentDefinitionClass(): string
    {
        return SurchargeTypeDefinition::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new StringField('name', 'name'))->addFlags(new ApiAware(), new Required()),
            (new LongTextField('customer_description', 'customerDescription'))->addFlags(new ApiAware()),
        ]);
    }
}
