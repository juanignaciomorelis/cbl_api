<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Contracts\Validation\Rule;

class ReceiptDateValidation implements Rule
{
    private ?string $errorMessage = null;

    private ?DateTime $associatedReceiptDate = null;

    /**
     * Constructor initializes the class with the required dependencies and sets the associated receipt date,
     * if a receipt with a "FechaComprobante" is provided.
     *
     * @param InvoiceDTOInterface $invoiceDTO The invoice data transfer object interface.
     * @param ReceiptRepository $receiptRepository The repository handling receipt operations.
     * @param Receipt|null $associatedReceipt Optional associated receipt to set its date if available.
     */
    public function __construct(
        private readonly InvoiceDTOInterface $invoiceDTO,
        private readonly ReceiptRepository $receiptRepository,
        ?Receipt $associatedReceipt = null
    ) {
        if ($associatedReceipt && $associatedReceipt->FechaComprobante) {
            $this->associatedReceiptDate = DateParser::parse($associatedReceipt->FechaComprobante);
            $this->associatedReceiptDate->setTime(0, 0);
        }
    }

    /**
     * Validates that the provided date value satisfies specific conditions
     * depending on the type of invoice or receipt and the associated rules
     * for MiPyME and general invoices.
     *
     * @param string $attribute The name of the attribute being validated.
     * @param mixed $value The value of the attribute being validated, expected to be a DateTime object.
     *
     * @return bool True if the date passes all validations; otherwise, false.
     */
    public function passes($attribute, $value): bool
    {
        if (!$value instanceof DateTime) {
            $this->errorMessage = "El formato de fecha no es válido.";
            return false;
        }

        $currentDate = new DateTime;
        $receiptDate = clone $value;
        $receiptDate->setTime(0, 0);

        // Validaciones para MiPyME
        if ($this->invoiceDTO->isMiPyME() && $this->invoiceDTO->getIssue()) {
            if (!$this->validateInvoiceMiPyME($this->invoiceDTO->getReceiptType(), $currentDate, $receiptDate)) {
                $this->errorMessage = "La fecha del comprobante MiPyME debe estar entre 5 días antes y 1 día después de la fecha actual.";
                return false;
            }

            if (!$this->validateMiPyMEDeCreditDebitNote($this->invoiceDTO->getReceiptType(), $currentDate, $receiptDate)) {
                $this->errorMessage = "La fecha de la nota de crédito/débito MiPyME no puede ser anterior a 5 días de la fecha actual o anterior a la fecha del comprobante asociado.";
                return false;
            }
        }

        // Validación general para facturas y notas de crédito/débito
        if ($this->invoiceDTO->getIssue()) {
            if (!$this->validateGeneralLimits($this->invoiceDTO->getReceiptType(), $currentDate, $receiptDate)) {
                $this->errorMessage = "No se puede emitir el comprobante con la fecha indicada porque existe una factura posterior. El comprobante se ha guardado como borrador.";
                return false;
            }
        }

        return true;
    }

    /**
     * Retrieves the error message or a default string indicating
     * that the voucher date is not valid.
     *
     * @return string The error message or default message.
     */
    public function message(): string
    {
        return $this->errorMessage ?? 'La fecha del comprobante no es válida.';
    }

    /**
     * Retrieves the error code associated with the receipt validation.
     *
     * @return string
     */
    public function getErrorCode(): string
    {
        return 'VALID_RECEIPT_DATE_ERROR';
    }

    /**
     * Valida si la fecha del comprobante MiPyME es válida según el tipo de comprobante y las fechas proporcionadas.
     *
     * @param string $receiptType Tipo de comprobante.
     * @param DateTime $currentDate Fecha actual.
     * @param DateTime $providedDate Fecha proporcionada para el comprobante.
     *
     * @return bool Indica si la validación es exitosa.
     */
    private function validateInvoiceMiPyME(string $receiptType, DateTime $currentDate, DateTime $providedDate): bool
    {
        if (ReceiptTypeEnum::FCA->equals($receiptType)) {
            $from = (clone $currentDate)->modify('-5 days');
            $to = (clone $currentDate)->modify('+1 day');
            $from->setTime(0, 0);
            $to->setTime(0, 0);

            if ($providedDate < $from || $providedDate > $to) {
                return false;
            }
        }

        return true;
    }

    /**
     * Valida si una nota de crédito o débito MiPyME es válida en función del tipo de comprobante y las fechas proporcionadas.
     *
     * @param string $receiptType Tipo de comprobante.
     * @param DateTime $currentDate Fecha actual.
     * @param DateTime $providedDate Fecha proporcionada.
     *
     * @return bool Indica si la validación fue exitosa.
     */
    private function validateMiPyMEDeCreditDebitNote(
        string    $receiptType,
        DateTime  $currentDate,
        DateTime  $providedDate
    ): bool
    {
        if (in_array(ReceiptTypeEnum::tryFrom($receiptType), [
            ReceiptTypeEnum::NDA,
            ReceiptTypeEnum::NCA,
        ])) {
            $from = (clone $currentDate)->modify('-5 days');
            $from->setTime(0, 0);

            if (empty($this->associatedReceiptDate)) {
                return true;
            }

            if (DateParser::lt($providedDate, $from) || DateParser::lt($providedDate, $this->associatedReceiptDate)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Valida los límites generales para un tipo de comprobante y las fechas proporcionadas.
     *
     * Valida que la fecha proporcionada cumpla con el límite inferior basado en el
     * tipo de comprobante y la última fecha registrada. Actualmente, la validación
     * del límite superior está deshabilitada según las definiciones del Product Owner.
     *
     * @param string $receiptType El tipo de comprobante.
     * @param DateTime $currentDate La fecha actual.
     * @param DateTime $providedDate La fecha proporcionada.
     *
     * @return bool Devuelve `true` si la fecha proporcionada cumple con el límite inferior, de lo contrario `false`.
     */
    private function validateGeneralLimits(
        string   $receiptType,
        DateTime $currentDate,
        DateTime $providedDate,
    ): bool
    {
        $lowerLimit = (clone $currentDate)->modify('-10 days');
        $receipt = $this->receiptRepository->getLastReceiptBySalesPointAndType($receiptType);
        if (!empty($receipt)) {
            $lowerLimit = DateParser::parse($receipt->FechaComprobante);
        }
        $lowerLimit->setTime(0, 0);

        // TODO: Validación de la fecha superior deshabilitada por definiciones del PO
        /*$upperLimit = (clone $currentDate)->modify('+10 days');
        $upperLimit->setTime(0, 0);

        if ($providedDate < $lowerLimit || $providedDate > $upperLimit) {
            return false;
        }*/

        // Validación del límite inferior
        return !DateParser::lt($providedDate, $lowerLimit);
    }
}
