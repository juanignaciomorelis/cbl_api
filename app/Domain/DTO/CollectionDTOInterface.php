<?php

namespace App\Domain\DTO;

use App\Domain\DTO\Ar\CollectionDetailDTO;
use App\Domain\DTO\Ar\CollectionsPaymentMethodDTO;

interface CollectionDTOInterface
{
    public function getCollectionDetail(): CollectionDetailDTO;
    public function getCollectionPaymentMethod(): CollectionsPaymentMethodDTO;
    public function toArray(): array;
}