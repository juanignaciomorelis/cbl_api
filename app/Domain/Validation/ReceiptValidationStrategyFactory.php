<?php

namespace App\Domain\Validation;

use App\Models\Usuario;
use App\Repositories\Mssql\UserConfigRepository;
use Carbon\Carbon;

class ReceiptValidationStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(Usuario $user, string $email, string $country, Carbon $planEndDate): ReceiptValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptValidationStrategy";
        $decimals = UserConfigRepository::getQuantityDecimals();

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt validation strategy for country '{$country}' not found.");

        return new $strategy($user, $email, $country, $planEndDate, $decimals);
    }
}