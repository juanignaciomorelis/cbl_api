<?php

namespace App\Domain\DTO;

use App\Domain\DTO\Ar\CollectionDetailDTO;
use App\Domain\DTO\Ar\CollectionsPaymentMethodDTO;

interface CollectionDTOInterface
{
    public function getCollectionDetail(): array;
    public function getCollectionPaymentMethod(): array;
    public function toArray(): array;
    public function setCollectionDetails(array $items): void;
    public function getTotal(): float;
    public function getTotalPaymentMethod(): float;
    public function getCollectionId(): ?int;
    public function getCollectionDate(): ?string;
    public function setDefaultCurrencyId(int $defaultCurrencyId): void;
}