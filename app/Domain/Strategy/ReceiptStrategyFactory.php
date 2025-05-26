<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\SaleCondition;
use App\Models\Usuario;

class ReceiptStrategyFactory
{
    /**
     * @throws \Throwable
     */
    public static function create(
        Usuario         $user,
        string          $email,
        string          $country,
        bool            $isMultiCurrency = false,
        array           $payload = [],
        ?SaleCondition  $saleCondition = null,
        ?Persona        $person = null,
        ?Receipt        $receipt = null,
        ?ReceiptHandler $receiptHandler = null
    ): InvoiceDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\Invoice\\InvoiceDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt strategy for country '{$country}' not found.");
        return new $strategy(
            $user,
            $country,
            $email,
            $isMultiCurrency,
            $saleCondition,
            $person,
            $receipt,
            $payload,
            $receiptHandler ?? new ReceiptHandler,
            new VATCalculator,
        );
    }
}
