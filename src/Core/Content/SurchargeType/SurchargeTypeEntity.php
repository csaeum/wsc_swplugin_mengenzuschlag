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

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\Tax\TaxEntity;

class SurchargeTypeEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;
    protected string $tagName;
    protected bool $enabled;
    protected bool $applyOncePerCart;
    protected float $smallQuantityAmount;
    protected float $largeQuantityAmount;
    protected ?string $adminNote = null;
    protected ?string $customerDescription = null;
    protected ?string $taxId = null;
    protected ?TaxEntity $tax = null;
    protected ?string $iconMediaId = null;
    protected ?MediaEntity $icon = null;

    /**
     * @var EntityCollection<SurchargeTypeTranslationEntity>|null
     */
    protected ?EntityCollection $translations = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getTagName(): string
    {
        return $this->tagName;
    }

    public function setTagName(string $tagName): void
    {
        $this->tagName = $tagName;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function isApplyOncePerCart(): bool
    {
        return $this->applyOncePerCart;
    }

    public function setApplyOncePerCart(bool $applyOncePerCart): void
    {
        $this->applyOncePerCart = $applyOncePerCart;
    }

    public function getSmallQuantityAmount(): float
    {
        return $this->smallQuantityAmount;
    }

    public function setSmallQuantityAmount(float $smallQuantityAmount): void
    {
        $this->smallQuantityAmount = $smallQuantityAmount;
    }

    public function getLargeQuantityAmount(): float
    {
        return $this->largeQuantityAmount;
    }

    public function setLargeQuantityAmount(float $largeQuantityAmount): void
    {
        $this->largeQuantityAmount = $largeQuantityAmount;
    }

    public function getAdminNote(): ?string
    {
        return $this->adminNote;
    }

    public function setAdminNote(?string $adminNote): void
    {
        $this->adminNote = $adminNote;
    }

    public function getCustomerDescription(): ?string
    {
        return $this->customerDescription;
    }

    public function setCustomerDescription(?string $customerDescription): void
    {
        $this->customerDescription = $customerDescription;
    }

    public function getTaxId(): ?string
    {
        return $this->taxId;
    }

    public function setTaxId(?string $taxId): void
    {
        $this->taxId = $taxId;
    }

    public function getTax(): ?TaxEntity
    {
        return $this->tax;
    }

    public function setTax(?TaxEntity $tax): void
    {
        $this->tax = $tax;
    }

    public function getIconMediaId(): ?string
    {
        return $this->iconMediaId;
    }

    public function setIconMediaId(?string $iconMediaId): void
    {
        $this->iconMediaId = $iconMediaId;
    }

    public function getIcon(): ?MediaEntity
    {
        return $this->icon;
    }

    public function setIcon(?MediaEntity $icon): void
    {
        $this->icon = $icon;
    }

    /**
     * @return EntityCollection<SurchargeTypeTranslationEntity>|null
     */
    public function getTranslations(): ?EntityCollection
    {
        return $this->translations;
    }

    /**
     * @param EntityCollection<SurchargeTypeTranslationEntity> $translations
     */
    public function setTranslations(EntityCollection $translations): void
    {
        $this->translations = $translations;
    }
}
