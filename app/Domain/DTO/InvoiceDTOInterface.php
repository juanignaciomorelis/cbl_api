<?php

namespace App\Domain\DTO;

use App\Models\Currency;

interface InvoiceDTOInterface
{
    public function setId(?int $id): void;

    public function setMode(string $mode): void;

    public function setProcessDate(?string $processDate): void;

    public function setReceiptDate(string $receiptDate): void;

    public function setExpirationDate(string $expirationDate): void;

    public function setType(string $type): void;

    public function setSalesPointId(int $salesPointId): void;

    public function setPersonId(int $personId): void;

    public function setRecipientType(string $recipientType): void;

    public function setDocumentNumber(string $documentNumber): void;

    public function setDocumentType(string $documentType): void;

    public function setTotalNetAmount(float $totalNetAmount): void;

    public function setTotalGrossAmount(float $totalGrossAmount): void;

    public function setSalesCondition(?string $salesCondition): void;

    public function setNumber(string $number): void;

    public function setTypeConcept(int $typeConcept): void;

    public function setHighDate(?string $highDate): void;

    public function setSent(bool $sent): void;

    public function setBalance(float $balance): void;

    public function setAmountNotRecorded(float $amountNotRecorded): void;

    public function setVATPerception(float $VATPerception): void;

    public function setPerceptionIIBB(float $perceptionIIBB): void;

    public function setSalesConditionId(?int $salesConditionId): void;

    public function setCurrencyId(int $currencyId): void;

    public function setExchangeRate(float $exchangeRate): void;

    public function setAttributes(?array $attributes): void;

    public function setApplyPerceptionRG5329(bool $applyPerceptionRG5329): void;

    public function setCAE(?string $cae): void;

    public function setCAEDate(?string $CAEDate): void;

    public function setError(?array $error): void;

    public function setSendDate(?string $sendDate): void;

    public function setShippingError(?array $shippingError): void;

    public function setReceivedDate(?string $receivedDate): void;

    public function setObservations(?string $observations): void;

    public function setJurisdictionId(?int $jurisdictionId): void;

    public function setUserHigh(?string $userHigh): void;

    public function setUserModify(?string $userModify): void;

    public function setSaleIntegrationId(?int $saleIntegrationId): void;

    public function setIntegrationId(?int $integrationId): void;

    public function setInventoryId(?int $inventoryId): void;

    public function setRemittanceNumber(?int $remittanceNumber): void;

    public function setPurchaseOrderNumber(?int $purchaseOrderNumber): void;

    public function setAdditionalUserId(?int $additionalUserId): void;

    public function setCommission(?float $commission): void;

    public function setSalesOrderId(?int $salesOrderId): void;

    public function setAssociatedReceiptId(?int $associatedReceiptId): void;

    public function setDateServiceSince(?string $dateServiceSince): void;

    public function setDateServiceTo(?string $dateServiceTo): void;

    public function setExternalRef(?string $externalRef): void;

    public function setPosOriginId(?int $posOriginId): void;

    public function setModificationDate(?string $modificationDate): void;

    public function setSellerId(?int $sellerId): void;

    public function setVATPerceptionRG53293(?float $VATPerceptionRG53293): void;

    public function setVATPerceptionRG532915(?float $VATPerceptionRG532915): void;

    public function setAfipObservations(?string $afipObservations): void;

    public function setItems(array $items): void;

    public function setTaxes(array $taxes): void;

    public function setSubtotal(float $subtotal): void;

    public function setTotal(float $total): void;

    public function getPayload(): array;

    public function getCurrency(): Currency;

    public function getSubtotal(): float;

    public function getSubTotalWithVAT(): float;

    public function getVAT(): float;

    public function getTotal(): float;

    public function getPerceptionIvaRG5329_15(): float;

    public function getPerceptionIvaRG5329_3(): float;

    public function getPerceptionIIBB(): float;

    public function getVATPerception(): float;

    public function getItems(): array;
}
