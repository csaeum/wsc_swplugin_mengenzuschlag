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

namespace WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType;

use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Tax\TaxDefinition;

class SurchargeTypeDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_surcharge_type';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return SurchargeTypeEntity::class;
    }

    public function getCollectionClass(): string
    {
        return SurchargeTypeCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new ApiAware(), new PrimaryKey(), new Required()),
            (new TranslatedField('name'))->addFlags(new ApiAware(), new Required()),
            (new StringField('tag_name', 'tagName'))->addFlags(new ApiAware(), new Required()),
            (new BoolField('enabled', 'enabled'))->addFlags(new ApiAware()),
            (new BoolField('apply_once_per_cart', 'applyOncePerCart'))->addFlags(new ApiAware()),
            (new FloatField('small_quantity_amount', 'smallQuantityAmount'))->addFlags(new ApiAware()),
            (new FloatField('large_quantity_amount', 'largeQuantityAmount'))->addFlags(new ApiAware()),
            (new LongTextField('admin_note', 'adminNote'))->addFlags(new ApiAware()),
            (new TranslatedField('customerDescription'))->addFlags(new ApiAware()),
            (new FkField('tax_id', 'taxId', TaxDefinition::class))->addFlags(new ApiAware()),
            new ManyToOneAssociationField('tax', 'tax_id', TaxDefinition::class, 'id', false),
            (new FkField('icon_media_id', 'iconMediaId', MediaDefinition::class))->addFlags(new ApiAware()),
            new ManyToOneAssociationField('icon', 'icon_media_id', MediaDefinition::class, 'id', false),
            new TranslationsAssociationField(SurchargeTypeTranslationDefinition::class, 'wsc_surcharge_type_id'),
        ]);
    }
}
