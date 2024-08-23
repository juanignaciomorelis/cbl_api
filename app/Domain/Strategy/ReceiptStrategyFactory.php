<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\InvoiceDTOInterface;

class ReceiptStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(int $userId, string $email, string $country, ?int $receiptId, array $payload): InvoiceDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\InvoiceDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt strategy for country '{$country}' not found.");

        return new $strategy($userId, $email, $country, $receiptId, $payload);
    }
}