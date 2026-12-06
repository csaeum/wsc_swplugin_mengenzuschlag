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
