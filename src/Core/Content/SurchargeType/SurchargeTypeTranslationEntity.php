<?php

declare(strict_types=1);

namespace WSC\WSC_SWPlugin_MengenZuschlag\Core\Content\SurchargeType;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class SurchargeTypeTranslationEntity extends Entity
{
    use EntityIdTrait;

    protected ?string $name = null;
    protected ?string $customerDescription = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getCustomerDescription(): ?string
    {
        return $this->customerDescription;
    }

    public function setCustomerDescription(?string $customerDescription): void
    {
        $this->customerDescription = $customerDescription;
    }
}
