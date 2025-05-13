<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\CollectionDTOInterface;
use App\Models\Receipt;
use App\Models\Usuario;

class CollectionStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(
        Usuario $user,
        string $email,
        string $country,
        bool $isMultiCurrency,
        ?int $collectionId,
        array $payload,
    ): CollectionDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\Collection\\CollectionDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Collection strategy for country '{$country}' not found.");
        return new $strategy($user, $email, $isMultiCurrency, $collectionId, $payload);
    }
}
