<?php

namespace App\Domain\Strategy;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\SaleCondition;
use App\Models\Usuario;
use App\Repositories\Mssql\PersonaRepository;

class ReceiptStrategyFactory
{
    /**
     * Creates a credit note from a given receipt and returns an InvoiceDTOInterface.
     *
     * This method takes in details of an associated receipt and additional parameters
     * to prepare a payload that represents the new credit note. The payload incorporates
     * information such as sale point, person details, receipt type, taxes, and custom attributes.
     *
     * @param Receipt $associatedReceipt The receipt to which the credit note is associated.
     * @param string|null $reason The reason or observation for issuing the credit note, if any.
     * @param Usuario $user The user responsible for creating the credit note.
     * @param string $country The country where the credit note is being issued.
     * @param bool $isMultiCurrency Indicates if the credit note involves multiple currencies.
     * @param bool $issue Whether to issue (finalize) the credit note immediately.
     *
     * @return InvoiceDTOInterface Returns an instance of InvoiceDTOInterface representing the newly created credit note.
     * @throws ContabiliumException|\Throwable
     */
    public static function createCreditNoteFromReceipt(
        Receipt $associatedReceipt,
        ?string $reason,
        Usuario $user,
        string  $country,
        bool    $isMultiCurrency = false,
        bool    $issue = false
    ): InvoiceDTOInterface
    {
        $type = ReceiptTypeEnum::getCreditNoteTypeForSaleInvoice($associatedReceipt->Tipo, true);

        $payload = [
            "salePointId" => $associatedReceipt->IDPuntoVenta,
            "personId" => $associatedReceipt->IDPersona,
            "typeReceipt" => $type,
            "recipientType" => $associatedReceipt->TipoDestinatario,
            "documentType" => $associatedReceipt->TipoDocumento,
            "documentNumber" => $associatedReceipt->NroDocumento,
            "mode" => $associatedReceipt->Modo,
            "typeConcept" => $associatedReceipt->TipoConcepto,
            "amountNotRecorded" => $associatedReceipt->ImporteNoGrabado,
            "VATPerception" => $associatedReceipt->PercepcionIVA,
            "perceptionIIBB" => $associatedReceipt->PercepcionIIBB,
            "saleConditionId" => $associatedReceipt->IDCondicionVenta,
            "saleCondition" => $associatedReceipt->CondicionVenta,
            "currencyId" => $associatedReceipt->IDMoneda,
            "exchangeRate" => $associatedReceipt->TipoDeCambio,
            "applyPerceptionRG5329" => $associatedReceipt->AplicaPercepcionRG5329,
            "jurisdictionId" => $associatedReceipt->IDJurisdiccion,
            "saleIntegrationId" => $associatedReceipt->IDIntegracionVenta,
            "integrationId" => $associatedReceipt->IDIntegracion,
            "inventoryId" => $associatedReceipt->IDInventario,
            "associatedReceiptId" => $associatedReceipt->ID,
            "sellerId" => $associatedReceipt->IDVendedor,
            "commission" => $associatedReceipt->Comision,
            "additionalUserId" => $associatedReceipt->IDUsuarioAdicional,
            "observations" => $reason ?? "",
            "issue" => $issue,
            "cancelInSameCurrency" => boolval($associatedReceipt->CancelaEnMismaMoneda),
            "items" => $associatedReceipt->receiptDetails->toArray(),
            "taxes" => $associatedReceipt->receiptTaxes->toArray(),
        ];

        if (!empty($associatedReceipt->Atributos)) {
            $payload['fceMiPYME'] = json_decode($associatedReceipt->Atributos, true)['esMiPyME'] ?? false;
        }

        return self::create(
            $user,
            $country,
            $isMultiCurrency,
            $payload,
            $associatedReceipt,
            $associatedReceipt->saleCondition,
            $associatedReceipt->person ?? null,
            resolve(ReceiptHandler::class)
        );
    }

    /**
     * Creates an invoice from an array-based payload and returns an InvoiceDTOInterface.
     *
     * This method uses the provided payload along with optional repositories and handlers
     * to resolve the necessary entities such as person details and sale conditions. If the optional
     * PersonaRepository or ReceiptHandler is not provided, they are resolved automatically.
     *
     * @param array $payload The data payload containing details for creating the invoice.
     * @param Usuario $user The user responsible for creating the invoice.
     * @param string $country The country where the invoice is being created.
     * @param bool $isMultiCurrency Indicates if the invoice involves multiple currencies.
     * @param PersonaRepository|null $personaRepository Optional repository to retrieve person-related details.
     * @param ReceiptHandler|null $receiptHandler Optional handler to manage receipt-related operations.
     *
     * @return InvoiceDTOInterface Returns an instance of InvoiceDTOInterface representing the created invoice.
     * @throws ContabiliumException|\Throwable
     */
    public static function createFromArray(
        array              $payload,
        Usuario            $user,
        string             $country,
        bool               $isMultiCurrency = false,
        ?Receipt           $receipt = null,
        ?PersonaRepository $personaRepository = null,
        ?ReceiptHandler    $receiptHandler = null
    ): InvoiceDTOInterface
    {
        if (empty($personaRepository)) {
            $personaRepository = resolve(PersonaRepository::class);
        }

        if (empty($receiptHandler)) {
            $receiptHandler = resolve(ReceiptHandler::class);
        }

        $person = null;
        if (isset($payload['personId']) && !isset($payload['person'])) {
            $person = $personaRepository->getById($payload['personId'])->first();
        }

        $saleCondition = $receiptHandler->getSalesCondition(
            $payload['saleConditionId'] ?? $payload['saleCondition'] ?? null
        );

        return self::create(
            $user,
            $country,
            $isMultiCurrency,
            $payload,
            $receipt,
            $saleCondition,
            $person,
            $receiptHandler
        );
    }

    /**
     * Creates a new InvoiceDTOInterface instance based on the provided parameters.
     *
     * This method dynamically resolves the appropriate country-specific InvoiceDTO strategy
     * based on the given country. It prepares and initializes the necessary dependencies,
     * including ReceiptHandler and VATCalculator, to construct the InvoiceDTO implementation.
     *
     * @param Usuario $user The user responsible for this operation.
     * @param string $country The country for which the invoice is being generated.
     * @param bool $isMultiCurrency Determines if the invoice supports multiple currencies. Default is false.
     * @param array $payload The additional data required for processing the invoice.
     * @param SaleCondition|null $saleCondition The sales condition that applies to the invoice, if any.
     * @param Persona|null $person The person associated with the invoice, if applicable.
     * @param ReceiptHandler|null $receiptHandler An optional instance of ReceiptHandler to override the default.
     *
     * @return InvoiceDTOInterface Returns an instance of InvoiceDTOInterface customized to the country.
     * @throws \InvalidArgumentException|\Throwable If a receipt strategy for the provided country does not exist.
     */
    public static function create(
        Usuario         $user,
        string          $country,
        bool            $isMultiCurrency = false,
        array           $payload = [],
        ?Receipt        $receipt = null,
        ?SaleCondition  $saleCondition = null,
        ?Persona        $person = null,
        ?ReceiptHandler $receiptHandler = null
    ): InvoiceDTOInterface
    {
        $strategy = ucfirst($country);
        $strategy = "App\\Domain\\DTO\\{$strategy}\\Invoice\\InvoiceDTO";

        throw_if(!class_exists($strategy), \InvalidArgumentException::class, "Receipt strategy for country '{$country}' not found.");
        return new $strategy(
            $user,
            $country,
            $isMultiCurrency,
            $receipt,
            $saleCondition,
            $person,
            $payload,
            $receiptHandler ?? new ReceiptHandler,
            new VATCalculator,
        );
    }
}
