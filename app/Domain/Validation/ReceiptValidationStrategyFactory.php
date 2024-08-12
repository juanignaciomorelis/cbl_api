<?php

namespace App\Domain\Validation;

class ReceiptValidationStrategyFactory
{
    public static function create(int $userId, string $country): ReceiptValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptValidationStrategy";

        return new $strategy($userId, $country);
    }
}