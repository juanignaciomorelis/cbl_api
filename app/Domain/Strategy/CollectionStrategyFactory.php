<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\CollectionDTOInterface;
use App\Models\Receipt;

class CollectionStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(
        int $userId,
        string $country,
        int $collectionId,
        Receipt $receipt,
    ): CollectionDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\CollectionDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Collection strategy for country '{$country}' not found.");
        return new $strategy($userId, $collectionId, $receipt);
    }
}