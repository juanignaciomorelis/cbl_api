<?php

namespace App\Domain\Validation;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Usuario;

class ReceiptValidationStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(Usuario $user, string $email, string $country, bool $isMultiCurrency, ?InvoiceDTOInterface $invoiceDTO): ReceiptValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptValidationStrategy";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt validation strategy for country '{$country}' not found.");

        return new $strategy($user, $email, $country, $isMultiCurrency, $invoiceDTO);
    }
}
