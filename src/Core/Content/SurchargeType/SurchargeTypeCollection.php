<?php

declare(strict_types=1);

namespace WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<SurchargeTypeEntity>
 */
class SurchargeTypeCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return SurchargeTypeEntity::class;
    }
}
