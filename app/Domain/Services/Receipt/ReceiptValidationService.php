<?php

namespace App\Domain\Services\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use App\Repositories\Mssql\ExchangeRateRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Rules\Receipt\ExchangeRateValidation;
use App\Rules\Receipt\ReceiptDateValidation;
use DateTime;
use Illuminate\Support\Facades\Log;

/**
 * Class ReceiptValidationService
 * @package App\Domain\Services\Receipt
 *
 * This class is responsible for validating exchange rates and receipt dates.
 * It uses the ExchangeRateRepository and ReceiptRepository to perform the necessary operations.
 */
class ReceiptValidationService
{
    /**
     * Constructor method for initializing the required repository dependencies.
     *
     * @param ExchangeRateRepository $exchangeRateRepository An instance of the exchange rate repository to handle exchange rate operations.
     * @param ReceiptRepository $receiptRepository An instance of the receipt repository to handle receipt-related operations.
     */
    public function __construct(
        private readonly ExchangeRateRepository $exchangeRateRepository,
        private readonly ReceiptRepository      $receiptRepository
    )
    {
    }

    /**
     * Validates the provided exchange rate against the latest exchange rate for a specific currency.
     *
     * @param float $exchangeRate The exchange rate value to validate.
     * @param bool $isCancelInSameCurrency
     * @return array|null Returns an array with error details if validation fails, or null if validation succeeds.
     */
    public function validateExchangeRate(float $exchangeRate, bool $isCancelInSameCurrency): ?array
    {
        try {

            if (!$isCancelInSameCurrency) {
                return null;
            }

            $price = $this->exchangeRateRepository->getLatestExchangeRate();

            $validator = new ExchangeRateValidation($price);

            if (!$validator->passes('exchangeRate', $exchangeRate)) {
                return [
                    'code' => $validator->getErrorCode(),
                    'message' => $validator->message()
                ];
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Error al validar el tipo de cambio: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validates the receipt date of an invoice against the defined rules and requirements.
     * If the validation fails, it returns an error code and message.
     * If validation is successful or an exception occurs, it returns null.
     *
     * @param InvoiceDTOInterface $invoiceDTO Data transfer object representing the invoice.
     * @param DateTime $receiptDate The date to be validated for the receipt.
     * @param Receipt|null $associatedReceipt An optional associated receipt, if any.
     *
     * @return array|null Returns an array with error code and message if validation fails, or null otherwise.
     */
    public function validateReceiptDate(
        InvoiceDTOInterface $invoiceDTO,
        DateTime            $receiptDate,
        ?Receipt            $associatedReceipt
    ): ?array
    {
        try {
            $validator = new ReceiptDateValidation(
                $invoiceDTO,
                $this->receiptRepository,
                $associatedReceipt
            );

            if (!$validator->passes('receiptDate', $receiptDate)) {
                return [
                    'code' => $validator->getErrorCode(),
                    'message' => $validator->message()
                ];
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Error al validar la fecha del recibo: ' . $e->getMessage());
            return null;
        }
    }
}
