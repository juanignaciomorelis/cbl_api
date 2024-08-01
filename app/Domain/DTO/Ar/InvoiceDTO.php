<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\Trait\DTOCommonMethodsTrait;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InvoiceDTO implements InvoiceDTOInterface
{
    use DTOCommonMethodsTrait;

    private ?int $id;
    private int $userId;
    private int $salesPointID;
    private ?int $personId;
    private string $type;
    private string $recipientType;
    private string $documentType;
    private string $documentNumber;
    private string $mode;
    private Carbon $receiptDate;
    private Carbon $expirationDate;
    private float $totalNetAmount;
    private float $totalGrossAmount;
    private ?string $salesCondition;
    private string $number;
    private int $typeConcept;
    private Carbon $highDate;
    private bool $sent;
    private float $balance;
    private float $amountNotRecorded;
    private float $VATPerception;
    private float $perceptionIIBB;
    private ?int $salesConditionID;
    private int $currencyId;
    private float $exchangeRate;
    private string $attributes;
    private bool $applyPerceptionRG5329;
    private ?string $cae;
    private ?Carbon $CAEDate;
    private ?array $error;
    private ?Carbon $processDate;
    private ?Carbon $sendDate;
    private ?array $shippingError;
    private ?Carbon $receivedDate;
    private ?string $observations;
    private ?int $idJurisdiction;
    private ?string $userHigh;
    private ?string $userModify;
    private ?int $idSaleIntegration;
    private ?int $integrationId;
    private ?int $inventoryId;
    private ?int $remittanceNumber;
    private ?int $purchaseOrderNumber;
    private ?int $additionalUserId;
    private ?float $commission;
    private ?int $salesOrderId;
    private ?int $associatedReceiptId;
    private ?Carbon $dateServiceSince;
    private ?Carbon $dateServiceTo;
    private ?string $externalRef;
    private ?int $posOriginId;
    private ?Carbon $modificationDate;
    private ?int $sellerID;
    private ?float $VATPerceptionRG53293;
    private ?float $VATPerceptionRG532915;
    private ?string $afipObservations;

    private Collection $items;
    private string $country;

    public function __construct(int $userId = null, string $country = null)
    {
        $this->userId = $userId;
        $this->country = $country;
    }

    public function setId(?int $id): void
    {
        $this->id = $id ?? null;
    }

    public function setSalesPointID(int $salesPointId): void
    {
        $this->salesPointID = $salesPointId;
    }

    public function setPersonId(?int $personId): void
    {
        $this->personId = $personId;
    }

    public function setRecipientType(string $recipientType): void
    {
        $this->recipientType = Str::upper($recipientType);
    }

    public function setDocumentType(string $documentType): void
    {
        $this->documentType = $documentType;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

        public function setDocumentNumber(string $documentNumber): void
    {
        $this->documentNumber = $documentNumber;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    public function setReceiptDate(string $receiptDate): void
    {
        $this->receiptDate = DateParser::parse($receiptDate);
    }

    public function setExpirationDate(string $expirationDate): void
    {
        $this->expirationDate = DateParser::parse($expirationDate);
    }

    public function setTotalNetAmount(float $totalNetAmount): void
    {
        $this->totalNetAmount = $totalNetAmount;
    }

    public function setTotalGrossAmount(float $totalGrossAmount): void
    {
        $this->totalGrossAmount = $totalGrossAmount;
    }

    public function setSalesCondition(?string $salesCondition): void
    {
        $this->salesCondition = $salesCondition;
    }

    public function setNumber(string $number): void
    {
        $this->number = $number === "" ? 0 : intval($number);
    }

    public function setTypeConcept(int $typeConcept): void
    {
        $this->typeConcept = $typeConcept;
    }

    public function setHighDate(?string $highDate): void
    {
        $this->highDate = $highDate ? DateParser::parse($highDate) : now();
    }

    public function setSent(bool $sent): void
    {
        $this->sent = $sent;
    }

    public function setBalance(float $balance): void
    {
        $this->balance = $balance;
    }

    public function setAmountNotRecorded(float $amountNotRecorded): void
    {
        $this->amountNotRecorded = $amountNotRecorded;
    }

    public function setVATPerception(float $VATPerception): void
    {
        $this->VATPerception = $VATPerception;
    }

    public function setPerceptionIIBB(float $perceptionIIBB): void
    {
        $this->perceptionIIBB = $perceptionIIBB;
    }

    public function setSalesConditionID(?int $salesConditionID): void
    {
        $this->salesConditionID = $salesConditionID;
    }

    public function setCurrencyId(int $currencyId): void
    {
        $this->currencyId = $currencyId;
    }

    public function setExchangeRate(float $exchangeRate): void
    {
        $this->exchangeRate = $exchangeRate;
    }

    public function setAttributes(?array $attributes): void
    {
        $this->attributes = !empty($attributes) ? json_encode($attributes) : "";
    }

    public function setApplyPerceptionRG5329(bool $applyPerceptionRG5329): void
    {
        $this->applyPerceptionRG5329 = $applyPerceptionRG5329;
    }

    public function setCAE(?string $cae): void
    {
        $this->cae = $cae ?? null;
    }

    public function setCAEDate(?string $CAEDate): void
    {
        $this->CAEDate = $CAEDate ? DateParser::parse($CAEDate) : null;
    }

    public function setError(?array $error): void
    {
        $this->error = $error ?? null;
    }

    public function setProcessDate(?string $processDate): void
    {
        $this->processDate = $processDate ? DateParser::parse($processDate) : null;
    }

    public function setSendDate(?string $sendDate): void
    {
        $this->sendDate = $sendDate ? DateParser::parse($sendDate) : null;
    }

    public function setShippingError(?array $shippingError): void
    {
        $this->shippingError = $shippingError ?? null;
    }

    public function setReceivedDate(?string $receivedDate): void
    {
        $this->receivedDate = $receivedDate ? DateParser::parse($receivedDate) : null;
    }

    public function setObservations(?string $observations): void
    {
        $this->observations = $observations ?? null;
    }

    public function setIdJurisdiction(?int $idJurisdiction): void
    {
        $this->idJurisdiction = $idJurisdiction ?? null;
    }

    public function setUserHigh(?string $userHigh): void
    {
        $this->userHigh = $userHigh ?? null;
    }

    public function setUserModify(?string $userModify): void
    {
        $this->userModify = $userModify ?? null;
    }

    public function setIdSaleIntegration(?int $idSaleIntegration): void
    {
        $this->idSaleIntegration = $idSaleIntegration ?? null;
    }

    public function setIntegrationId(?int $integrationId): void
    {
        $this->integrationId = $integrationId ?? null;
    }

    public function setInventoryId(?int $inventoryId): void
    {
        $this->inventoryId = $inventoryId ?? null;
    }

    public function setRemittanceNumber(?int $remittanceNumber): void
    {
        $this->remittanceNumber = $remittanceNumber ?? null;
    }

    public function setPurchaseOrderNumber(?int $purchaseOrderNumber): void
    {
        $this->purchaseOrderNumber = $purchaseOrderNumber ?? null;
    }

    public function setAdditionalUserId(?int $additionalUserId): void
    {
        $this->additionalUserId = $additionalUserId ?? null;
    }

    public function setCommission(?float $commission): void
    {
        $this->commission = $commission ?? null;
    }

    public function setSalesOrderId(?int $salesOrderId): void
    {
        $this->salesOrderId = $salesOrderId ?? null;
    }

    public function setAssociatedReceiptId(?int $associatedReceiptId): void
    {
        $this->associatedReceiptId = $associatedReceiptId ?? null;
    }

    public function setDateServiceSince(?string $dateServiceSince): void
    {
        $this->dateServiceSince = $dateServiceSince ? DateParser::parse($dateServiceSince) : null;
    }

    public function setDateServiceTo(?string $dateServiceTo): void
    {
        $this->dateServiceTo = $dateServiceTo ? DateParser::parse($dateServiceTo) : null;
    }

    public function setExternalRef(?string $externalRef): void
    {
        $this->externalRef = $externalRef ?? null;
    }

    public function setPosOriginId(?int $posOriginId): void
    {
        $this->posOriginId = $posOriginId ?? null;
    }

    public function setModificationDate(?string $modificationDate): void
    {
        $this->modificationDate = $modificationDate ? DateParser::parse($modificationDate) : null;
    }

    public function setSellerID(?int $sellerID): void
    {
        $this->sellerID = $sellerID ?? null;
    }

    public function setVATPerceptionRG53293(?float $VATPerceptionRG53293): void
    {
        $this->VATPerceptionRG53293 = $VATPerceptionRG53293 ?? null;
    }

    public function setVATPerceptionRG532915(?float $VATPerceptionRG532915): void
    {
        $this->VATPerceptionRG532915 = $VATPerceptionRG532915 ?? null;
    }

    public function setAfipObservations(?string $afipObservations): void
    {
        $this->afipObservations = $afipObservations ?? null;
    }

    public function setItems(?array $items): void
    {
        $this->items = collect($items);
    }

    /**
     * Get the payload for the application.
     *
     * @return array
     * @throws \Throwable
     */
    public function getPayload(): array
    {
        $salesCondition = $this->getSalesCondition();
        $payload = [
            "IDComprobante" => $this->id ?? null,
            "IDUsuario" => $this->userId ?? null,
            "IDPuntoVenta" => $this->salesPointID ?? null,
            "IDPersona" => $this->personId ?? null,
            "TipoDestinatario" => $this->recipientType ?? null,
            "TipoDocumento" => $this->documentType ?? null,
            "NroDocumento" => $this->documentNumber ?? null,
            "Modo" => $this->getUpdatedMode(),
            "Tipo" => $this->type ?? null,
            "FechaComprobante" => $this->receiptDate ?? null,
            "FechaVencimiento" => $this->expirationDate ?? null,
            "ImporteTotalNeto" => $this->totalNetAmount ?? null,
            "ImporteTotalBruto" => $this->totalGrossAmount ?? null,
            "CondicionVenta" => $salesCondition->Nombre ?? '',
            "Numero" => $this->getUpdatedReceiptNumber(),
            "TipoConcepto" => $this->typeConcept ?? null,
            "FechaAlta" => $this->highDate ?? null,
            "Enviada" => $this->sent ?? null,
            "Saldo" => $this->balance ?? null,
            "ImporteNoGrabado" => $this->amountNotRecorded ?? null,
            "PercepcionIVA" => $this->VATPerception ?? null,
            "PercepcionIIBB" => $this->perceptionIIBB ?? null,
            "IDCondicionVenta" => $salesCondition->IDCondicionVenta ?? 0,
            "IDMoneda" => $this->currencyId ?? null,
            "TipoDeCambio" => $this->getUpdatedExchangeRate(),
            "Atributos" => $this->attributes ?? null,
            "AplicaPercepcionRG5329" => $this->applyPerceptionRG5329 ?? null,
            "CAE" => $this->cae ?? null,
            "FechaCAE" => $this->CAEDate ?? null,
            "Error" => $this->error ?? null,
            "FechaProceso" => $this->getUpdatedProcessDate(),
            "FechaEnvio" => $this->sendDate ?? null,
            "ErrorEnvio" => $this->shippingError ?? null,
            "FechaRecepcion" => $this->receivedDate ?? null,
            "Observaciones" => $this->observations ?? null,
            "IDJurisdiccion" => $this->idJurisdiction ?? null,
            "UsuarioAlta" => $this->userHigh ?? null,
            "UsuarioModificacion" => $this->userModify ?? null,
            "IDIntegracionVenta" => $this->idSaleIntegration ?? null,
            "IDIntegracion" => $this->integrationId ?? null,
            "IDInventario" => $this->getUpdatedInventory(),
            "NroRemito" => $this->remittanceNumber ?? null,
            "NroOrdenCompra" => $this->purchaseOrderNumber ?? null,
            "IDUsuarioAdicional" => $this->additionalUserId ?? null,
            "Comision" => ($this->commission ?? null) ?: $this->getCommission(),
            "IDOrdenVenta" => $this->salesOrderId ?? null,
            "IDComprobanteAsociado" => $this->associatedReceiptId ?? null,
            "FechaServicioDesde" => $this->dateServiceSince ?? null,
            "FechaServicioHasta" => $this->dateServiceTo ?? null,
            "ReferenciaExterna" => $this->externalRef ?? null,
            "IDOrigenPOS" => $this->posOriginId ?? null,
            "FechaModificacion" => $this->modificationDate ?? null,
            "IDVendedor" => $this->sellerID ?? null,
            "PercepcionIVARG53293" => $this->VATPerceptionRG53293 ?? null,
            "PercepcionIVARG532915" => $this->VATPerceptionRG532915 ?? null,
            "ObservacionesAFIP" => $this->afipObservations ?? null,
            "items" => $this->items ?? null,
        ];

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }
}