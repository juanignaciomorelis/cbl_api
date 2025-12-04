<?php

namespace App\Domain\DTO;

class VATCalculator
{
    /**
     * Calculate vat amount based on the vat type and given percentage.
     *
     * @param array $items
     * @param float $vatType
     * @param float $percentage The percentage
     * @return float                   The total IVA
     */
    public function calculateVatAmount(array $items, float $vatType, float $percentage): float
    {
        $total = 0;

        foreach ($items as $item) {
            if ($item->getApplyPerceptionRG5329() && $item->getVat() == $vatType) {
                $total += $this->calculateItemTotal($item);
            }
        }

        return $total * $percentage / 100;
    }

    private function calculateItemTotal(InvoiceDetailDTOInterface $item): float
    {
        $itemTotal = $item->getUnitPrice() * $item->getQuantity();
        if ($item->getDiscount() > 0) {
            $itemTotal -= $itemTotal * ($item->getDiscount() / 100);
        }
        return $itemTotal;
    }
}
