<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\VATCalculator;
use App\Domain\Strategy\ReceiptDetailFactory;

class InvoiceCalculator
{
    private const VAT_RATE_10_5 = 10.5;
    private const VAT_RATE_1_5 = 1.5;
    private const VAT_RATE_21 = 21;
    private const VAT_RATE_3 = 3;
    private const ZERO_AMOUNT = 0.0;
    private const HUNDRED_PERCENT = 100.0;

    /**
     * Constructor de la clase.
     *
     * @param VATCalculator $vatCalculator Calculador de IVA
     */
    public function __construct(
        private readonly VATCalculator $vatCalculator
    )
    {
    }

    /**
     * Calcula el monto total de IVA para todos los ítems.
     *
     * @param array $items Lista de ítems de la factura
     * @param ReceiptDetailFactory $factory Fábrica de detalles de factura
     * @return float Monto total de IVA
     */
    public function calculateVAT(array $items, ReceiptDetailFactory $factory): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)->sum(function (InvoiceDetailDTOInterface $item) use ($factory) {
            if ($item->getVat() > 0) {
                return $factory->calculatePriceWithVat($item) - $factory->calculatePriceWithoutVat($item);
            }
            return self::ZERO_AMOUNT;
        });
    }

    /**
     * Calcula el monto de percepción de IVA RG5329 al 1.5%.
     *
     * @param array $items Lista de ítems de la factura
     * @return float Monto de percepción
     */
    public function calculatePerceptionIvaRG5329_15(array $items): float
    {
        return $this->vatCalculator->calculateVatAmount($items, self::VAT_RATE_10_5, self::VAT_RATE_1_5);
    }

    /**
     * Calcula el monto de percepción de IVA RG5329 al 3%.
     *
     * @param array $items Lista de ítems de la factura
     * @return float Monto de percepción
     */
    public function calculatePerceptionIvaRG5329_3(array $items): float
    {
        return $this->vatCalculator->calculateVatAmount($items, self::VAT_RATE_21, self::VAT_RATE_3);
    }

    /**
     * Calcula el monto de percepción de IIBB.
     *
     * @param float $subtotal Subtotal de la factura
     * @param float $perceptionRate Tasa de percepción
     * @return float Monto de percepción
     */
    public function calculatePerceptionIIBB(float $subtotal, float $perceptionRate): float
    {
        if ($perceptionRate <= 0) {
            return self::ZERO_AMOUNT;
        }

        return $subtotal * $perceptionRate / self::HUNDRED_PERCENT;
    }

    /**
     * Calcula el monto de percepción de IVA.
     *
     * @param float $subtotal Subtotal de la factura
     * @param float $perceptionRate Tasa de percepción
     * @return float Monto de percepción
     */
    public function calculateVATPerception(float $subtotal, float $perceptionRate): float
    {
        if ($perceptionRate <= 0) {
            return self::ZERO_AMOUNT;
        }

        return $subtotal * $perceptionRate / self::HUNDRED_PERCENT;
    }

    /**
     * Calcula el subtotal (sin IVA) de la factura.
     *
     * @param array $items Lista de ítems de la factura
     * @param ReceiptDetailFactory $factory Fábrica de detalles de factura
     * @return float Subtotal de la factura
     */
    public function calculateSubtotal(array $items, ReceiptDetailFactory $factory): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)->sum(function (InvoiceDetailDTOInterface $item) use ($factory) {
            return $factory->calculatePriceWithoutVat($item);
        });
    }

    /**
     * Calcula el subtotal con IVA de la factura.
     *
     * @param array $items Lista de ítems de la factura
     * @param ReceiptDetailFactory $factory Fábrica de detalles de factura
     * @return float Subtotal con IVA de la factura
     */
    public function calculateSubtotalWithVAT(array $items, ReceiptDetailFactory $factory): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)->sum(function (InvoiceDetailDTOInterface $item) use ($factory) {
            return $factory->calculateTotalWithVat($item);
        });
    }

    /**
     * Calcula el total de la factura incluyendo IVA y percepciones.
     *
     * @param float $vat IVA total
     * @param float $subtotal Subtotal
     * @param float $amountNotRecorded Monto no grabado
     * @param float $vatPerception Percepción de IVA
     * @param float $perceptionIIBB Percepción de IIBB
     * @param float $internalTaxes Impuestos internos
     * @return float Total de la factura
     */
    public function calculateTotal(
        float $vat,
        float $subtotal,
        float $amountNotRecorded,
        float $vatPerception,
        float $perceptionIIBB,
        float $internalTaxes
    ): float
    {
        return $vat + $subtotal + $amountNotRecorded + $vatPerception + $perceptionIIBB + $internalTaxes;
    }

    /**
     * Calcula el total de bonificaciones.
     *
     * @param array $items Lista de ítems de la factura
     * @return float Total de bonificaciones
     */
    public function calculateTotalBonuses(array $items): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)->sum(function (InvoiceDetailDTOInterface $item) {
            return ($item->getUnitPrice() * $item->getDiscount() / self::HUNDRED_PERCENT);
        });
    }

    /**
     * Calcula los totales de IVA agrupados por tasa.
     *
     * @param array $items Lista de ítems de la factura
     * @return array Totales de IVA por tasa
     */
    public function calculateVatTotals(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $vatTotals = [];

        foreach ($items as $item) {
            $vatRate = (string)$item->getVat();

            if (!isset($vatTotals[$vatRate])) {
                $vatTotals[$vatRate] = 0;
            }

            $vatTotals[$vatRate] += $item->getUnitPriceWithVat();
        }

        return $vatTotals;
    }

    /**
     * Calcula el total del costo interno.
     *
     * @param array $items Lista de ítems de la factura
     * @param ReceiptDetailFactory $factory Fábrica de detalles de factura
     * @return float Total del costo interno
     */
    public function calculateTotalInternalCost(array $items, ReceiptDetailFactory $factory): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)->sum(function (InvoiceDetailDTOInterface $item) use ($factory) {
            return $factory->calculateTotalWithVat($item);
        });
    }

    /**
     * Calcula el total de impuestos.
     *
     * @param float $amountNotRecorded Monto no grabado
     * @param float $vatPerception Percepción de IVA
     * @param float $perceptionIIBB Percepción de IIBB
     * @param float $perceptionRG5329_15 Percepción RG5329 1.5%
     * @param float $perceptionRG5329_3 Percepción RG5329 3%
     * @param bool $applyPerceptionRG5329 Si se aplica la percepción RG5329
     * @param float $minPerceptionAmount Monto mínimo para aplicar percepción
     * @return float Total de impuestos
     */
    public function calculateTotalTaxes(
        float $amountNotRecorded,
        float $vatPerception,
        float $perceptionIIBB,
        float $perceptionRG5329_15,
        float $perceptionRG5329_3,
        bool  $applyPerceptionRG5329,
        float $minPerceptionAmount
    ): float
    {
        $totalRG5329 = $perceptionRG5329_15 + $perceptionRG5329_3;

        $rg5329Amount = ($applyPerceptionRG5329 && $totalRG5329 >= $minPerceptionAmount)
            ? $totalRG5329
            : 0;

        return $amountNotRecorded + $vatPerception + $perceptionIIBB + $rg5329Amount;
    }

    /**
     * Calcula el monto no gravable.
     *
     * @param array $items Lista de ítems de la factura
     * @param ReceiptDetailFactory $factory Fábrica de detalles de factura
     * @return float Monto no gravable
     */
    public function calculateNonTaxableAmount(array $items, ReceiptDetailFactory $factory): float
    {
        if (empty($items)) {
            return self::ZERO_AMOUNT;
        }

        return collect($items)
            ->filter(function (InvoiceDetailDTOInterface $item) {
                return $item->getVat() == 0;
            })
            ->sum(function (InvoiceDetailDTOInterface $item) use ($factory) {
                return $factory->calculateTotalWithoutVat($item);
            });
    }

    /**
     * Calcula el total neto (con IVA y otros impuestos).
     *
     * @param float $subtotalWithVAT Subtotal con IVA
     * @param float $totalTaxes Total de impuestos
     * @return float Total neto
     */
    public function calculateTotalNetAmount(float $subtotalWithVAT, float $totalTaxes): float
    {
        return round($subtotalWithVAT + $totalTaxes, 2);
    }

    /**
     * Calcula el total de percepciones.
     *
     * @param float $vatPerception Percepción de IVA
     * @param float $perceptionIIBB Percepción de IIBB
     * @param float $perceptionRG5329_15 Percepción RG5329 1.5%
     * @param float $perceptionRG5329_3 Percepción RG5329 3%
     * @return float Total de percepciones
     */
    public function calculateTotalPerceptions(
        float $vatPerception,
        float $perceptionIIBB,
        float $perceptionRG5329_15,
        float $perceptionRG5329_3
    ): float
    {
        return $vatPerception + $perceptionIIBB + $perceptionRG5329_15 + $perceptionRG5329_3;
    }
}
