<?php

namespace App\Domain\Strategy;

class ReceiptStrategyFactory
{
    public static function create(int $userId, string $country): ReceiptStrategyInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Strategy\\{$strategy}\\ReceiptStrategy";

        return new $strategy($userId, $country);
    }
}