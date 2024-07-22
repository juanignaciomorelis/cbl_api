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
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FCAInvoiceDTO implements ReceiptDTOInterface
{
    private ?int $id;
    private int $userId;
    private int $salesPointID;
    private int $personId;
    private string $recipientType;
    private string $documentNumber;
    private string $mode;
    private string $type;
    private Carbon $receiptDate;
    private Carbon $expirationDate;
    private float $totalNetAmount;
    private float $totalGrossAmount;
    private string $salesCondition;
    private int $number;
    private int $typeConcept;
    private Carbon $highDate;
    private bool $sent;
    private float $balance;
    private float $amountNotRecorded;
    private float $VATPerception;
    private float $PerceptionIIBB;
    private int $salesConditionID;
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

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function setReceiptDate(string $receiptDate): void
    {
        $this->receiptDate = Carbon::createFromFormat("Y-m-d H:i:s", $receiptDate);
    }

    public function setExpirationDate(string $expirationDate): void
    {
        $this->expirationDate = Carbon::createFromFormat("Y-m-d H:i:s", $expirationDate);
    }

    public function setTotalNetAmount(float $totalNetAmount): void
    {
        $this->totalNetAmount = $totalNetAmount;
    }

    public function setTotalGrossAmount(float $totalGrossAmount): void
    {
        $this->totalGrossAmount = $totalGrossAmount;
    }

    /**
     * @throws \Throwable
     */
    public function setSalesCondition(?string $salesCondition): void
    {
        $this->salesCondition = $salesCondition;
    }

    /**
     * @throws \Exception
     */
    public function setNumber(string $number): void
    {
        $this->number = $number === "" ? "0" : $number;
    }

    public function setTypeConcept(int $typeConcept): void
    {
        $this->typeConcept = $typeConcept;
    }

    public function setHighDate(?string $highDate): void
    {
        $this->highDate = $highDate
            ? Carbon::createFromFormat("Y-m-d H:i:s", $highDate) : now();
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

    public function setPerceptionIIBB(float $PerceptionIIBB): void
    {
        $this->PerceptionIIBB = $PerceptionIIBB;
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
        $this->attributes = ! empty($attributes) ? json_encode($attributes) : "";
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
        $this->dateCAE = $dateCAE ? Carbon::createFromFormat("Y-m-d H:i:s", $dateCAE) : null;
    }

    public function setError(?array $error): void
    {
        $this->error = $error ?? null;
    }

    public function setDateProcess(?string $dateProcess): void
    {
        $this->dateProcess = $dateProcess ? Carbon::createFromFormat("Y-m-d H:i:s", $dateProcess) : null;
    }

    public function setSendDate(?string $sendDate): void
    {
        $this->sendDate = $sendDate ? Carbon::createFromFormat("Y-m-d H:i:s", $sendDate) : null;
    }

    public function setShippingError(?array $shippingError): void
    {
        $this->shippingError = $shippingError ?? null;
    }

    public function setDateReceived(?string $dateReceived): void
    {
        $this->dateReceived = $dateReceived ? Carbon::createFromFormat("Y-m-d H:i:s", $dateReceived) : null;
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
        $this->dateServiceSince = $dateServiceSince ? Carbon::createFromFormat("Y-m-d H:i:s", $dateServiceSince) : null;
    }

    public function setDateServiceTo(?string $dateServiceTo): void
    {
        $this->dateServiceTo = $dateServiceTo ? Carbon::createFromFormat("Y-m-d H:i:s", $dateServiceTo) : null;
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
        $this->modificationDate = $modificationDate ? Carbon::createFromFormat("Y-m-d H:i:s", $modificationDate) : null;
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

    /**
     * @return array
     * @throws \Throwable
     */
    public function getPayload(): array
    {
        $salesCondition = $this->getSalesCondition();
        return [
            "id" => $this->id,
            "userId" => $this->userId,
            "salesPointID" => $this->salesPointID,
            "personId" => $this->personId,
            "recipientType" => $this->recipientType,
            "documentNumber" => $this->documentNumber,
            "mode" => $this->mode,
            "type" => $this->type,
            "receiptDate" => $this->receiptDate,
            "expirationDate" => $this->expirationDate,
            "totalNetAmount" => $this->totalNetAmount,
            "totalGrossAmount" => $this->totalGrossAmount,
            "salesCondition" => $salesCondition->Nombre ?? "",
            "number" => $this->number,
            "typeConcept" => $this->typeConcept,
            "highDate" => $this->highDate,
            "sent" => $this->sent,
            "balance" => $this->balance,
            "amountNotRecorded" => $this->amountNotRecorded,
            "VATPerception" => $this->VATPerception,
            "PerceptionIIBB" => $this->PerceptionIIBB,
            "salesConditionID" => $salesCondition->IDCondicionVenta ?? 0,
            "currencyId" => $this->currencyId,
            "exchangeRate" => $this->exchangeRate,
            "attributes" => $this->attributes,
            "applyPerceptionRG5329" => $this->applyPerceptionRG5329,
            "cae" => $this->cae,
            "dateCAE" => $this->dateCAE,
            "error" => $this->error,
            "dateProcess" => $this->dateProcess,
            "sendDate" => $this->sendDate,
            "shippingError" => $this->shippingError,
            "dateReceived" => $this->dateReceived,
            "observations" => $this->observations,
            "idJurisdiction" => $this->idJurisdiction,
            "userHigh" => $this->userHigh,
            "userModify" => $this->userModify,
            "idSaleIntegration" => $this->idSaleIntegration,
            "integrationId" => $this->integrationId,
            "inventoryId" => $this->inventoryId,
            "remittanceNumber" => $this->remittanceNumber,
            "purchaseOrderNumber" => $this->purchaseOrderNumber,
            "additionalUserId" => $this->additionalUserId,
            "commission" => $this->commission ?: $this->getCommission(),
            "salesOrderId" => $this->salesOrderId,
            "associatedReceiptId" => $this->associatedReceiptId,
            "dateServiceSince" => $this->dateServiceSince,
            "dateServiceTo" => $this->dateServiceTo,
            "externalRef" => $this->externalRef,
            "posOriginId" => $this->posOriginId,
            "modificationDate" => $this->modificationDate,
            "sellerID" => $this->sellerID,
            "VATPerceptionRG53293" => $this->VATPerceptionRG53293,
            "VATPerceptionRG532915" => $this->VATPerceptionRG532915,
            "afipObservations" => $this->afipObservations,
        ];
    }

    /**
     * @return CondicionesVenta
     */
    private function getSalesCondition(): CondicionesVenta
    {
        $salesConditionRepository = new CondicionesVentaRepository($this->userId, $this->country);
        return $salesConditionRepository->getCondition($this->salesConditionID, $this->salesCondition ? Str::ucfirst($this->salesCondition) : null);
    }

    /**
     * @return float
     */
    private function getCommission(): float
    {
        $userId = $this->sellerID ?? $this->additionalUserId;
        $additionalUser = new UsuarioAdicionalRepository($userId, $this->country);
        return $additionalUser->getCommission();
    }
}