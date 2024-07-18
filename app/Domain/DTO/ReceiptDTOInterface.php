<?php

namespace App\Domain\DTO;

use Carbon\Carbon;

interface ReceiptDTOInterface
{
    public function setId(?int $id): void;

    public function setUserId(int $userId): void;

    public function setSalesPointID(int $salesPointId): void;

    public function setPersonId(int $personId): void;

    public function setRecipientType(string $recipientType): void;

    public function setDocumentNumber(string $documentNumber): void;

    public function setMode(string $mode): void;

    public function setType(string $type): void;

    public function setReceiptDate(Carbon $receiptDate): void;

    public function setExpirationDate(Carbon $expirationDate): void;

    public function setTotalNetAmount(float $totalNetAmount): void;

    public function setTotalGrossAmount(float $totalGrossAmount): void;

    public function setConditionSale(string $conditionSale): void;

    public function setNumber(int $number): void;

    public function setTypeConcept(int $typeConcept): void;

    public function setHighDate(Carbon $highDate): void;

    public function setSent(bool $sent): void;

    public function setBalance(float $balance): void;

    public function setAmountNotRecorded(float $amountNotRecorded): void;

    public function setVATPerception(float $VATPerception): void;

    public function setPerceptionIIBB(float $PerceptionIIBB): void;

    public function setSalesConditionID(int $salesConditionID): void;

    public function setIDCurrency(int $idCurrency): void;

    public function setExchangeRate(float $exchangeRate): void;

    public function setAttributes(array $attributes): void;

    public function setApplyPerceptionRG5329(bool $applyPerceptionRG5329): void;

    public function setCAE(?string $cae): void;

    public function setDateCAE(?Carbon $dateCAE): void;

    public function setError(?array $error): void;

    public function setDateProcess(?Carbon $dateProcess): void;

    public function setSendDate(?Carbon $sendDate): void;

    public function setShippingError(?array $shippingError): void;

    public function setDateReceived(?Carbon $dateReceived): void;

    public function setObservations(?string $observations): void;

    public function setIdJurisdiction(?int $idJurisdiction): void;

    public function setUserHigh(?string $userHigh): void;

    public function setUserModify(?string $userModify): void;

    public function setIdSaleIntegration(?int $idSaleIntegration): void;

    public function setIntegrationId(?int $integrationId): void;

    public function setInventoryId(?int $InventoryId): void;

    public function setRemittanceNumber(?int $remittanceNumber): void;

    public function setPurchaseOrderNumber(?int $purchaseOrderNumber): void;

    public function setAdditionalUserId(?int $additionalUserId): void;

    public function setCommission(?float $commission): void;

    public function setSalesOrderId(?int $salesOrderId): void;

    public function setAssociatedReceiptId(?int $associatedReceiptId): void;

    public function setDateServiceSince(?Carbon $dateServiceSince): void;

    public function setDateServiceTo(?Carbon $dateServiceTo): void;

    public function setExternalRef(?string $externalRef): void;

    public function setPosOriginId(?int $PosOriginId): void;

    public function setModificationDate(?Carbon $modificationDate): void;

    public function setSellerID(?int $sellerID): void;

    public function setVATPerceptionRG53293(?float $vATPerceptionRG53293): void;

    public function setVATPerceptionRG532915(?float $vATPerceptionRG532915): void;

    public function setAfipObservations(?string $afipObservations): void;

    public function getPayload(): array;
}
