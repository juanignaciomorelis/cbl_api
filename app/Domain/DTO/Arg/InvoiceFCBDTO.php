<?php

namespace App\Domain\DTO\Arg;

use App\Domain\DTO\ReceiptDTOInterface;
use App\Exceptions\ContabiliumException;
use App\Models\CondicionesVenta;
use App\Models\Persona;
use App\Models\Usuario;
use App\Models\UsuarioAddin;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InvoiceFCBDTO implements ReceiptDTOInterface
{
    private ?int $id;
    private int $userId;
    private int $salesPointID;
    private int $personId;
    private string $recipientType;
    private string $documentNumber;
    private string $mode;
    private Carbon $receiptDate;
    private Carbon $expirationDate;
    private float $totalNetAmount;
    private float $totalGrossAmount;
    private ?string $salesCondition;
    private int $number;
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
    private ?Carbon $dateCAE;
    private ?array $error;
    private ?Carbon $dateProcess;
    private ?Carbon $sendDate;
    private ?array $shippingError;
    private ?Carbon $dateReceived;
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

    public function __construct(?int $userId, ?string $country)
    {
        $this->userId = $userId ?? JWTAuth::id();
        $this->country = $country ?? JWTAuth::country();
    }

    public function setId(?int $id): void
    {
        $this->id = $id ?? null;
    }

    public function setSalesPointID(int $salesPointId): void
    {
        $this->salesPointID = $salesPointId;
    }

    public function setPersonId(int $personId): void
    {
        $this->personId = $personId;
    }

    public function setRecipientType(string $recipientType): void
    {
        $this->recipientType = Str::upper($recipientType);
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

    public function setDateCAE(?string $dateCAE): void
    {
        $this->dateCAE = $dateCAE ? DateParser::parse($dateCAE) : null;
    }

    public function setError(?array $error): void
    {
        $this->error = $error ?? null;
    }

    public function setDateProcess(?string $dateProcess): void
    {
        $this->dateProcess = $dateProcess ? DateParser::parse($dateProcess) : null;
    }

    public function setSendDate(?string $sendDate): void
    {
        $this->sendDate = $sendDate ? DateParser::parse($sendDate) : null;
    }

    public function setShippingError(?array $shippingError): void
    {
        $this->shippingError = $shippingError ?? null;
    }

    public function setDateReceived(?string $dateReceived): void
    {
        $this->dateReceived = $dateReceived ? DateParser::parse($dateReceived) : null;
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
     * @return array
     */
    public function getPayload(): array
    {
        $salesCondition = $this->getSalesCondition();
        $payload = [
            "id" => $this->id ?? null,
            "userId" => $this->userId ?? null,
            "salesPointID" => $this->salesPointID ?? null,
            "personId" => $this->personId ?? null,
            "recipientType" => $this->recipientType ?? null,
            "documentNumber" => $this->documentNumber ?? null,
            "mode" => $this->mode ?? null,
            "type" => "FCB",
            "receiptDate" => $this->receiptDate ?? null,
            "expirationDate" => $this->expirationDate ?? null,
            "totalNetAmount" => $this->totalNetAmount ?? null,
            "totalGrossAmount" => $this->totalGrossAmount ?? null,
            "salesCondition" => $salesCondition->Nombre ?? '',
            "number" => $this->number ?? null,
            "typeConcept" => $this->typeConcept ?? null,
            "highDate" => $this->highDate ?? null,
            "sent" => $this->sent ?? null,
            "balance" => $this->balance ?? null,
            "amountNotRecorded" => $this->amountNotRecorded ?? null,
            "VATPerception" => $this->VATPerception ?? null,
            "perceptionIIBB" => $this->perceptionIIBB ?? null,
            "salesConditionID" => $salesCondition->IDCondicionVenta ?? 0,
            "currencyId" => $this->currencyId ?? null,
            "exchangeRate" => $this->exchangeRate ?? null,
            "attributes" => $this->attributes ?? null,
            "applyPerceptionRG5329" => $this->applyPerceptionRG5329 ?? null,
            "cae" => $this->cae ?? null,
            "dateCAE" => $this->dateCAE ?? null,
            "error" => $this->error ?? null,
            "dateProcess" => $this->dateProcess ?? null,
            "sendDate" => $this->sendDate ?? null,
            "shippingError" => $this->shippingError ?? null,
            "dateReceived" => $this->dateReceived ?? null,
            "observations" => $this->observations ?? null,
            "idJurisdiction" => $this->idJurisdiction ?? null,
            "userHigh" => $this->userHigh ?? null,
            "userModify" => $this->userModify ?? null,
            "idSaleIntegration" => $this->idSaleIntegration ?? null,
            "integrationId" => $this->integrationId ?? null,
            "inventoryId" => $this->inventoryId ?? null,
            "remittanceNumber" => $this->remittanceNumber ?? null,
            "purchaseOrderNumber" => $this->purchaseOrderNumber ?? null,
            "additionalUserId" => $this->additionalUserId ?? null,
            "commission" => ($this->commission ?? null) ?: $this->getCommission(),
            "salesOrderId" => $this->salesOrderId ?? null,
            "associatedReceiptId" => $this->associatedReceiptId ?? null,
            "dateServiceSince" => $this->dateServiceSince ?? null,
            "dateServiceTo" => $this->dateServiceTo ?? null,
            "externalRef" => $this->externalRef ?? null,
            "posOriginId" => $this->posOriginId ?? null,
            "modificationDate" => $this->modificationDate ?? null,
            "sellerID" => $this->sellerID ?? null,
            "VATPerceptionRG53293" => $this->VATPerceptionRG53293 ?? null,
            "VATPerceptionRG532915" => $this->VATPerceptionRG532915 ?? null,
            "afipObservations" => $this->afipObservations ?? null,
            "items" => $this->items ?? null,
        ];

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }

    /**
     * @return CondicionesVenta|null
     */
    private function getSalesCondition(): ?CondicionesVenta
    {
        $salesConditionID = $this->salesConditionID ?? null;
        $salesCondition = $this->salesCondition ?? null;

        $salesConditionRepository = new CondicionesVentaRepository($this->userId, $this->country);
        return $salesConditionRepository->getCondition(
            $salesConditionID,
            $salesCondition ? Str::ucfirst($salesCondition) : null);
    }

    /**
     * @return float|null
     */
    private function getCommission(): ?float
    {
        if (!isset($this->sellerID) && !isset($this->additionalUserId)) {
            return null;
        }

        $userId = $this->sellerID ?? $this->additionalUserId;
        return (new UsuarioAdicionalRepository($userId, $this->country))->getCommission();
    }
}