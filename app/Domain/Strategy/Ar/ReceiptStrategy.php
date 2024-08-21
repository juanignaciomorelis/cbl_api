<?php

namespace App\Domain\Strategy\Ar;

use App\Domain\DTO\Ar\InvoiceDTO;
use App\Domain\Strategy\ReceiptStrategyInterface;

class ReceiptStrategy implements ReceiptStrategyInterface
{

    public function __construct(private int $userId, private string $country)
    {
    }

    /**
     * Builds an Invoice DTO object from the given payload array.
     *
     * @param array $payload The payload array containing the data for the Invoice DTO.
     * @return array The payload array of the Invoice DTO object.
     * @throws \Throwable
     */
    public function build(array $payload, ?int $id = null): array
    {
        $dto = new InvoiceDTO($this->userId, $this->country);

        $dto->setId($id);
        $dto->setType($payload['type']);
        $dto->setMode($payload['mode']);
        $dto->setReceiptDate($payload['receipt_date']);
        $dto->setExpirationDate($payload['expiration_date']);
        $dto->setSalesPointId($payload['sales_point_id']);
        $dto->setPersonId($payload['person_id']);
        $dto->setRecipientType($payload['recipient_type']);
        $dto->setDocumentType($payload['document_type']);
        $dto->setDocumentNumber($payload['document_number']);
        $dto->setTotalNetAmount($payload['total_net_amount']);
        $dto->setTotalGrossAmount($payload['total_gross_amount']);
        $dto->setNumber($payload['number']);
        $dto->setTypeConcept($payload['type_concept']);
        $dto->setSent($payload['sent']);
        $dto->setBalance($payload['balance']);
        $dto->setAmountNotRecorded($payload['amount_not_recorded']);
        $dto->setVATPerception($payload['vat_perception']);
        $dto->setPerceptionIIBB($payload['perception_iibb']);
        $dto->setCurrencyId($payload['currency_id']);
        $dto->setExchangeRate($payload['exchange_rate']);
        $dto->setApplyPerceptionRG5329($payload['apply_perception_rg5329']);

        $dto->setHighDate($payload['high_date'] ?? null);
        $dto->setProcessDate($payload['process_date'] ?? null);
        $dto->setSalesConditionId($payload['sales_condition_id'] ?? null);
        $dto->setSalesCondition($payload['sales_condition'] ?? null);
        $dto->setAttributes($payload['attributes'] ?? null);
        $dto->setCAE($payload['cae'] ?? null);
        $dto->setCAEDate($payload['cae_date'] ?? null);
        $dto->setError($payload['error'] ?? null);
        $dto->setSendDate($payload['send_date'] ?? null);
        $dto->setShippingError($payload['shipping_error'] ?? null);
        $dto->setReceivedDate($payload['received_date'] ?? null);
        $dto->setObservations($payload['observations'] ?? null);
        $dto->setJurisdictionId($payload['jurisdiction_id'] ?? null);
        $dto->setUserHigh($payload['user_high'] ?? null);
        $dto->setUserModify($payload['user_modify'] ?? null);
        $dto->setSaleIntegrationId($payload['sale_integration_id'] ?? null);
        $dto->setIntegrationId($payload['integration_id'] ?? null);
        $dto->setInventoryId($payload['inventory_id'] ?? null);
        $dto->setRemittanceNumber($payload['remittance_number'] ?? null);
        $dto->setPurchaseOrderNumber($payload['purchase_order_number'] ?? null);
        $dto->setAdditionalUserId($payload['additional_user_id'] ?? null);
        $dto->setCommission($payload['commission'] ?? null);
        $dto->setSalesOrderId($payload['sales_order_id'] ?? null);
        $dto->setAssociatedReceiptId($payload['associated_receipt_id'] ?? null);
        $dto->setDateServiceSince($payload['date_service_since'] ?? null);
        $dto->setDateServiceTo($payload['date_service_to'] ?? null);
        $dto->setExternalRef($payload['external_ref'] ?? null);
        $dto->setPosOriginId($payload['pos_origin_id'] ?? null);
        $dto->setModificationDate($payload['modification_date'] ?? null);
        $dto->setSellerId($payload['seller_id'] ?? null);
        $dto->setVATPerceptionRG53293($payload['vat_perception_rg53293'] ?? null);
        $dto->setVATPerceptionRG532915($payload['vat_perception_rg532915'] ?? null);
        $dto->setAfipObservations($payload['afip_observations'] ?? null);
        $dto->setItems($payload['items'] ?? []);

        return $dto->getPayload();
    }
}