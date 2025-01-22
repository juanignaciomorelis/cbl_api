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
        string $email,
        string $country,
        ?int $collectionId,
        array $payload,
    ): CollectionDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\CollectionDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Collection strategy for country '{$country}' not found.");
        return new $strategy($userId, $email, $collectionId, $payload);
    }
}