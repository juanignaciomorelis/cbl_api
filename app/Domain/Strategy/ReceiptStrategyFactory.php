<?php

namespace App\Domain\Strategy;

class ReceiptStrategyFactory
{
    public static function create(int $id, string $country): ReceiptStrategyInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Strategy\\{$strategy}\\ReceiptStrategy";

        return new $strategy($id, $country);
    }
}