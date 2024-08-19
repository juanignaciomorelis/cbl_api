<?php

namespace App\Domain\Strategy;

class ReceiptStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(int $userId, string $country): ReceiptStrategyInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Strategy\\{$strategy}\\ReceiptStrategy";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt strategy for country '{$country}' not found.");

        return new $strategy($userId, $country);
    }
}