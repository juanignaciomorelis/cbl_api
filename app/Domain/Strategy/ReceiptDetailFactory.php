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

    /**
     * Creates an InvoiceDetailDTO object from the given array of item data and additional parameters.
     *
     * @param array $item The array containing item data to be used for creating the DTO.
     * @param Persona|null $person The Persona object which may be used to apply a fixed discount percentage.
     * @param bool $usesFinalPriceWithVAT Indicates whether the final price includes VAT and if adjustments are necessary.
     * @param Usuario|null $user An optional Usuario object used for loading related models.
     * @param bool $applyVat Determines whether VAT should be applied during price adjustments.
     *
     * @return InvoiceDetailDTO Returns the created InvoiceDetailDTO object containing the processed item data.
     */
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

    /**
     * Calculates the total price including VAT based on the given invoice details.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing unit price, discount, and VAT information.
     * @return float The total price including VAT.
     */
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

    /**
     * Calculates the total amount including VAT for multiple items based on the given invoice details.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing unit price, discount, VAT, and quantity information.
     * @return float The total amount including VAT for the specified quantity.
     */
    public function calculateTotalWithVat(InvoiceDetailDTO $dto): float
    {
        $priceWithVat = $this->calculatePriceWithVat($dto);
        return $dto->getQuantity() * $priceWithVat;
    }

    /**
     * Calculates the total price excluding VAT based on the given invoice details.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing unit price and discount information.
     * @return float The total price excluding VAT.
     */
    public function calculatePriceWithoutVat(InvoiceDetailDTO $dto): float
    {
        return $this->priceCalculator->calculatePriceWithDiscount(
            $dto->getUnitPrice(),
            $dto->getDiscount()
        );
    }

    /**
     * Calculates the total price without VAT based on the given invoice details.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing unit price, discount, and quantity information.
     * @return float The total price without VAT.
     */
    public function calculateTotalWithoutVat(InvoiceDetailDTO $dto): float
    {
        $priceWithoutVat = $this->calculatePriceWithoutVat($dto);
        return $dto->getQuantity() * $priceWithoutVat;
    }

    /**
     * Calculates the internal cost of an invoice detail based on various parameters and pricing logic.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing information about the invoice details.
     * @param int $currencyId The ID of the current currency.
     * @param int $defaultCurrencyId The ID of the default currency.
     * @param float $exchangeRate The exchange rate used for currency conversion.
     * @return float The calculated internal cost.
     */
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


    /**
     * Retrieves the unit price of an item without applying the exchange rate, based on the provided details.
     *
     * @param InvoiceDetailDTO $dto Data transfer object containing necessary details such as unit price and currency information.
     * @param int $currencyId The identifier of the current currency.
     * @param int $defaultCurrencyId The identifier of the default currency.
     * @param float $exchangeRate The exchange rate to be considered for conversion.
     * @return float The unit price of the item without applying the exchange rate.
     */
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
