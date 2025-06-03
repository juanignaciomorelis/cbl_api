<?php

namespace App\Domain\Validation;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Usuario;

class ReceiptValidationStrategyFactory
{
    /**
     * Creates and returns an instance of the receipt validation strategy based on the specified country.
     *
     * @param Usuario $user The user initiating the receipt validation.
     * @param string $email The email address associated with the receipt validation request.
     * @param string $country The country code used to determine the validation strategy.
     * @param bool $isMultiCurrency Indicates whether the receipt involves multiple currencies.
     * @param InvoiceDTOInterface|null $invoiceDTO An optional invoice data transfer object providing additional details.
     *
     * @return ReceiptValidationInterface An instance of the corresponding receipt validation strategy.
     * @throws \InvalidArgumentException|\Throwable If the validation strategy for the given country does not exist.
     *
     */
    public static function create(Usuario $user, string $email, string $country, bool $isMultiCurrency, ?InvoiceDTOInterface $invoiceDTO): ReceiptValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptValidationStrategy";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt validation strategy for country '{$country}' not found.");

        return new $strategy($user, $email, $country, $isMultiCurrency, $invoiceDTO);
    }

    /**
     * Creates and returns an instance of the receipt delete validation strategy based on the specified country.
     *
     * @param Usuario $user The user requesting the deletion.
     * @param string $country The country code used to determine the validation strategy.
     * @param int $receiptId The ID of the receipt to be deleted.
     *
     * @return mixed An instance of the corresponding receipt delete validation strategy.
     * @throws \InvalidArgumentException|\Throwable If the validation strategy for the given country does not exist.
     *
     */
    public static function createForDelete(Usuario $user, string $country, int $receiptId): ReceiptDeleteValidationInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\Validation\\{$strategy}\\ReceiptDeleteValidationStrategy";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt delete validation strategy for country '{$country}' not found.");

        return new $strategy($user, $receiptId);
    }
}
