<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Models\Usuario;
use Carbon\Carbon;

class ReceiptStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(
        Usuario $user,
        string $email,
        string $country,
        Carbon $planEndDate,
        array $payload = [],
        ?int $receiptId = null,
    ): InvoiceDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\InvoiceDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt strategy for country '{$country}' not found.");
        return new $strategy(
            $user,
            $email,
            $planEndDate,
            $receiptId,
            $payload,
            resolve(VATCalculator::class),
            resolve(ReceiptHandler::class, ['userId' => $user->IDUsuario, 'country' => $country])
        );
    }
}