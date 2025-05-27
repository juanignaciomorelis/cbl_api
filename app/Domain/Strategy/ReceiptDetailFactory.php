<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\Ar\Invoice\InvoiceDetailDTO;
use App\Domain\DTO\Ar\Invoice\InvoiceRelatedEntityService;
use App\Domain\DTO\Ar\Invoice\PriceCalculator;
use App\Models\Persona;
use App\Models\Usuario;

class ReceiptDetailFactory
{

    public function __construct(
        private readonly PriceCalculator $priceCalculator,
        private readonly InvoiceRelatedEntityService $entityService
    )
    {
    }

    public function createFromArray(
        array $item,
        ?Persona $person,
        bool $usesFinalPriceWithVAT,
        ?Usuario $user = null,
        bool $applyVat = false
    ): InvoiceDetailDTO {
        // Ajustar el precio unitario si es necesario
        $item = $this->adjustUnitPriceForVat($item, $usesFinalPriceWithVAT, $applyVat);

        // Crear el DTO básico
        $defaultDiscount = $person?->PorcentajeDescFijo ?? 0;
        $invoiceDetail = new InvoiceDetailDTO($item, $defaultDiscount);

        // Cargar modelos relacionados si se proporcionaron IDs
        $this->loadRelatedModels($invoiceDetail, $user);

        return $invoiceDetail;
    }

    public function calculatePriceWithVat(InvoiceDetailDTO $dto): float
    {
        $priceWithDiscount = $this->priceCalculator->calculatePriceWithDiscount(
            $dto->getUnitPrice(),
            $dto->getDiscount()
        );

        return $this->priceCalculator->calculatePriceWithVat(
            $priceWithDiscount,
            $dto->getVat()
        );
    }

    public function calculateTotalWithVat(InvoiceDetailDTO $dto): float
    {
        $priceWithVat = $this->calculatePriceWithVat($dto);
        return $dto->getQuantity() * $priceWithVat;
    }

    public function calculatePriceWithoutVat(InvoiceDetailDTO $dto): float
    {
        return $this->priceCalculator->calculatePriceWithDiscount(
            $dto->getUnitPrice(),
            $dto->getDiscount()
        );
    }

    public function calculateTotalWithoutVat(InvoiceDetailDTO $dto): float
    {
        $priceWithoutVat = $this->calculatePriceWithoutVat($dto);
        return $dto->getQuantity() * $priceWithoutVat;
    }

    public function getInternalCost(InvoiceDetailDTO $dto, int $currencyId, int $defaultCurrencyId, float $exchangeRate): float
    {
        if ($dto->getConceptId()) {
            $ppp = $this->entityService->getWeightedAveragePrice($dto->getConceptId());
            return $this->priceCalculator->calculateInternalCost(
                $currencyId,
                $dto->getCurrencyId(),
                $defaultCurrencyId,
                $ppp,
                $exchangeRate
            );
        }

        return 0;
    }


    public function getUnitPriceWithoutExchangeRate(InvoiceDetailDTO $dto, int $currencyId, int $defaultCurrencyId, float $exchangeRate): float
    {
        if ($dto->getConceptId()) {
            return $this->priceCalculator->calculatePriceWithoutExchangeRate(
                $currencyId,
                $dto->getCurrencyId(),
                $defaultCurrencyId,
                $dto->getUnitPrice(),
                $exchangeRate
            );
        }

        return $dto->getUnitPrice();
    }

    private function loadRelatedModels(InvoiceDetailDTO $dto, ?Usuario $user): void
    {
        // Cargar concepto si existe ID
        if ($dto->getConceptId()) {
            $concept = $this->entityService->getConceptById($dto->getConceptId());
            $dto->setConceptModel($concept);

            if (empty($dto->getCurrencyId()) && !empty($concept)) {
                $dto->setCurrencyId($concept?->IDMoneda);
            }
        }

        // Cargar categoría si existe ID
        if ($dto->getCategoryId()) {
            $dto->setCategoryModel($this->entityService->getCategoryById($dto->getCategoryId()));
        }

        // Cargar plan de cuenta si existe ID y usuario
        if ($dto->getAccountPlanId() && $user) {
            $dto->setAccountPlanModel($this->entityService->getAccountPlanById($dto->getAccountPlanId()));
        }
    }

    private function adjustUnitPriceForVat(array $item, bool $usesFinalPriceWithVAT, bool $applyVat): array
    {
        if ($applyVat && $usesFinalPriceWithVAT && isset($item['unitPrice']) && isset($item['iva'])) {
            $item['unitPrice'] = $item['unitPrice'] / (1 + $item['iva'] / 100);
        }

        return $item;
    }
}
