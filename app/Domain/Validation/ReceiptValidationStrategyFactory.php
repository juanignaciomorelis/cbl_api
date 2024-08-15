<?php

namespace App\Domain\Validation;

class ReceiptValidationStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(int $userId, string $country): ReceiptValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptValidationStrategy";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt validation strategy for country '{$country}' not found.");

        return new $strategy($userId, $country);
    }
}