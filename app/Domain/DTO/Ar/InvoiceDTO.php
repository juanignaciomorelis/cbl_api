<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\Trait\DTOCommonMethodsTrait;
use App\Models\Currency;
use App\Repositories\Mssql\ReceiptRepository;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Str;

class InvoiceDTO implements InvoiceDTOInterface
{
    use DTOCommonMethodsTrait;

    private const SPACE_SYMBOL = ' ';
    private const HYPHEN_SYMBOL = '-';

    private ?int $id;
    private int $userId;
    private ?int $salesPointId;
    private ?int $personId;
    private ?string $type;
    private ?string $recipientType;
    private ?string $documentType;
    private ?string $documentNumber;
    private ?string $mode;
    private ?Carbon $receiptDate;
    private ?Carbon $expirationDate;
    private ?float $totalNetAmount;
    private ?float $totalGrossAmount;
    private ?string $salesCondition;
    private ?string $number;
    private ?int $typeConcept;
    private ?Carbon $highDate;
    private bool $sent;
    private ?float $balance;
    private ?float $amountNotRecorded;
    private ?float $VATPerception;
    private ?float $perceptionIIBB;
    private ?int $salesConditionId;
    private ?int $currencyId;
    private ?float $exchangeRate;
    private ?string $attributes;
    private ?bool $applyPerceptionRG5329;
    private ?string $cae;
    private ?Carbon $CAEDate;
    private ?array $error;
    private ?Carbon $processDate;
    private ?Carbon $sendDate;
    private ?array $shippingError;
    private ?Carbon $receivedDate;
    private ?string $observations;
    private ?int $jurisdictionId;
    private ?string $userHigh;
    private ?string $userModify;
    private ?int $saleIntegrationId;
    private ?int $integrationId;
    private ?int $inventoryId;
    private ?int $remittanceNumber;
    private ?int $purchaseOrderNumber;
    private ?int $additionalUserId;
    private ?float $commission;
    private ?int $salesOrderId;
    private ?string $associatedReceipt;
    private ?int $associatedReceiptId;
    private ?Carbon $dateServiceSince;
    private ?Carbon $dateServiceTo;
    private ?string $externalRef;
    private ?int $posOriginId;
    private ?Carbon $modificationDate;
    private ?int $sellerId;
    private ?float $VATPerceptionRG53293;
    private ?float $VATPerceptionRG532915;
    private ?string $afipObservations;
    private string $country;
    private array $items;
    private array $taxes;
    private float $subtotal;
    private float $total;

    /**
     * @throws \Throwable
     */
    public function __construct(int $userId = null, string $email = null, string $country = null, int $receiptId = null, array $payload = [])
    {

        $this->userId = $userId;
        $this->country = $country;

        $salesCondition = $this->getSalesCondition($payload['sales_condition_id'] ?? null, $payload['sales_condition'] ?? null);

        $this->id = $receiptId;
        $this->salesPointId = $payload['sales_point_id'] ?? null;
        $this->salesOrderId = $payload['sales_order_id'] ?? null;
        $this->personId = $payload['person_id'] ?? null;
        $this->type = $payload['type'] ?? null;
        $this->recipientType = isset($payload['recipient_type']) ? Str::upper($payload['recipient_type']) : null;
        $this->documentType = $payload['document_type'] ?? null;
        $this->documentNumber = $payload['document_number'] ?? null;
        $this->mode = $this->getUpdatedMode($this->type, $payload['mode'] ?? null);
        $this->receiptDate = isset($payload['receipt_date']) ? DateParser::parse($payload['receipt_date']) : now();
        $this->expirationDate = isset($payload['expiration_date']) ? DateParser::parse($payload['expiration_date']) : now();
        $this->totalNetAmount = $payload['total_net_amount'] ?? null;
        $this->totalGrossAmount = $payload['total_gross_amount'] ?? null;
        $this->salesCondition = $salesCondition?->Nombre ?? '';
        $this->number = $this->getUpdatedReceiptNumber();
        $this->typeConcept = $payload['type_concept'] ?? null;
        $this->highDate = (!$receiptId && isset($payload['high_date'])) ? DateParser::parse($payload['high_date']) : now();
        $this->sent = $payload['sent'] ?? false;
        $this->balance = $payload['balance'] ?? null;
        $this->amountNotRecorded = $payload['amount_not_recorded'] ?? null;
        $this->VATPerception = $payload['vat_perception'] ?? null;
        $this->perceptionIIBB = $payload['perception_iibb'] ?? null;
        $this->salesConditionId = $salesCondition?->IDCondicionVenta ?? 0;
        $this->currencyId = $payload['currency_id'] ?? 0;
        $this->exchangeRate = $this->getUpdatedExchangeRate();
        $this->attributes = $payload['attributes'] ?? null;
        $this->applyPerceptionRG5329 = $payload['apply_perception_rg5329'] ?? false;
        $this->cae = $payload['cae'] ?? null;
        $this->CAEDate = isset($payload['cae_date']) ? DateParser::parse($payload['cae_date']) : null;
        $this->error = $payload['error'] ?? null;
        $this->processDate = $this->getUpdatedProcessDate($this->mode, $this->type, $payload['process_date'] ?? null);
        $this->sendDate = isset($payload['send_date']) ? DateParser::parse($payload['send_date']) : null;
        $this->shippingError = $payload['shipping_error'] ?? null;
        $this->receivedDate = isset($payload['received_date']) ? DateParser::parse($payload['received_date']) : null;
        $this->observations = $payload['observations'] ?? null;
        $this->jurisdictionId = $payload['jurisdiction_id'] ?? null;
        $this->saleIntegrationId = $payload['sale_integration_id'] ?? null;
        $this->integrationId = $payload['integration_id'] ?? null;
        $this->userHigh = !$receiptId ? $email : null;
        $this->userModify = $receiptId ? $email : null;
        $this->inventoryId = $this->getUpdatedInventory();
        $this->remittanceNumber = $payload['remittance_number'] ?? null;
        $this->purchaseOrderNumber = $payload['purchase_order_number'] ?? null;
        $this->additionalUserId = $payload['additional_user_id'] ?? null;
        $this->commission = $payload['commission'] ?? $this->getCommission($payload['seller_id'] ?? null, $payload['additional_user_id'] ?? null);
        $this->associatedReceipt = $payload['associated_receipt'] ?? null;
        $this->associatedReceiptId = $this->getAssociatedReceiptId($this->userId, $this->personId, $this->type, $this->associatedReceipt);
        $this->dateServiceSince = isset($payload['date_service_since']) ? DateParser::parse($payload['date_service_since']) : null;
        $this->dateServiceTo = isset($payload['date_service_to']) ? DateParser::parse($payload['date_service_to']) : null;
        $this->externalRef = $payload['external_ref'] ?? null;
        $this->posOriginId = $payload['pos_origin_id'] ?? null;
        $this->modificationDate = ($receiptId && isset($payload['modification_date'])) ? DateParser::parse($payload['modification_date']) : now();
        $this->sellerId = $payload['seller_id'] ?? null;
        $this->VATPerceptionRG53293 = $payload['vat_perception_rg53293'] ?? null;
        $this->VATPerceptionRG532915 = $payload['vat_perception_rg532915'] ?? null;
        $this->afipObservations = $payload['afip_observations'] ?? null;

        $this->items = $payload['items'] ?? [];
        $this->taxes = $payload['taxes'] ?? [];
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    public function setSubtotal(float $subtotal): void
    {
        $this->subtotal = $subtotal;
    }

    public function setTotal(float $total): void
    {
        $this->total = $total;
    }

    public function setTaxes(array $taxes): void
    {
        $this->taxes = $taxes;
    }

    public function toArray(): array
    {
        $payload = [
            "IDUsuario" => $this->userId,
            "IDPuntoVenta" => $this->salesPointId,
            "IDPersona" => $this->personId,
            "TipoDestinatario" => $this->recipientType,
            "TipoDocumento" => $this->documentType,
            "NroDocumento" => $this->documentNumber,
            "Modo" => $this->mode,
            "Tipo" => $this->type,
            "FechaComprobante" => $this->receiptDate,
            "FechaVencimiento" => $this->expirationDate,
            "ImporteTotalNeto" => $this->totalNetAmount,
            "ImporteTotalBruto" => $this->totalGrossAmount,
            "CondicionVenta" => $this->salesCondition,
            "Numero" => $this->number,
            "TipoConcepto" => $this->typeConcept,
            "FechaAlta" => $this->highDate,
            "Enviada" => $this->sent,
            "Saldo" => $this->balance,
            "ImporteNoGrabado" => $this->amountNotRecorded,
            "PercepcionIVA" => $this->VATPerception,
            "PercepcionIIBB" => $this->perceptionIIBB,
            "IDCondicionVenta" => $this->salesConditionId,
            "IDMoneda" => $this->currencyId,
            "TipoDeCambio" => $this->exchangeRate,
            "Atributos" => $this->attributes,
            "AplicaPercepcionRG5329" => $this->applyPerceptionRG5329,
            "CAE" => $this->cae,
            "FechaCAE" => $this->CAEDate,
            "Error" => $this->error,
            "FechaProceso" => $this->processDate,
            "FechaEnvio" => $this->sendDate,
            "ErrorEnvio" => $this->shippingError,
            "FechaRecepcion" => $this->receivedDate,
            "Observaciones" => $this->observations,
            "IDJurisdiccion" => $this->jurisdictionId,
            "UsuarioAlta" => $this->userHigh,
            "UsuarioModificacion" => $this->userModify,
            "IDIntegracionVenta" => $this->saleIntegrationId,
            "IDIntegracion" => $this->integrationId,
            "IDInventario" => $this->inventoryId,
            "NroRemito" => $this->remittanceNumber,
            "NroOrdenCompra" => $this->purchaseOrderNumber,
            "IDUsuarioAdicional" => $this->additionalUserId,
            "Comision" => $this->commission,
            "IDOrdenVenta" => $this->salesOrderId,
            "IDComprobanteAsociado" => $this->associatedReceiptId,
            "FechaServicioDesde" => $this->dateServiceSince,
            "FechaServicioHasta" => $this->dateServiceTo,
            "ReferenciaExterna" => $this->externalRef,
            "IDOrigenPOS" => $this->posOriginId,
            "FechaModificacion" => $this->modificationDate,
            "IDVendedor" => $this->sellerId,
            "PercepcionIVARG53293" => $this->VATPerceptionRG53293,
            "PercepcionIVARG532915" => $this->VATPerceptionRG532915,
            "ObservacionesAFIP" => $this->afipObservations,
        ];

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }

    public function getCurrency(): Currency
    {
        return Currency::find($this->currencyId);
    }

    public function getVAT(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTO $item) {
            if ($item->getVat() > 0) {
                return $item->getTotalWithVat() - $item->getTotalWithoutVat();
            }

            return 0;
        });
    }

    public function getPerceptionIvaRG5329_15(): float
    {
        return $this->calculateVatAmount(10.5, 1.5);
    }

    public function getPerceptionIvaRG5329_3(): float
    {
        return $this->calculateVatAmount(21, 3);
    }

    public function getPerceptionIIBB(): float
    {
        return $this->perceptionIIBB > 0 ? ($this->getSubtotal() * $this->perceptionIIBB / 100) : 0;
    }

    public function getVATPerception(): float
    {
        return $this->VATPerception > 0 ? ($this->getSubtotal() * $this->VATPerception / 100) : 0;
    }

    public function getInternalTaxes()
    {
        return !empty($this->taxes) ? collect($this->taxes)->first()->Importe : 0;
    }

    public function getSubtotal(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTO $item) {
            return $item->getTotalWithoutVat();
        });
    }

    public function getSubTotalWithVAT(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTO $item) {
            return $item->getTotalWithVat();
        });
    }

    public function getTotal(): float
    {
        return $this->getVAT() + $this->getSubTotal() + $this->amountNotRecorded + $this->getVATPerception() + $this->getPerceptionIIBB() + $this->getInternalTaxes();
    }

    public function getItems(): array
    {
        $items = [];

        if (empty($this->items)) {
            return $this->items;
        }

        foreach ($this->items as $item) {
            $items[] = new InvoiceDetailDTO($item);
        }
        return $items;
    }

    /**
     * Calculates the total for an individual $item.
     * @param InvoiceDetailDTOInterface $item The item under consideration
     * @return float                Total calculation for $item
     */
    protected function calculateItemTotal(InvoiceDetailDTOInterface $item): float
    {
        $itemTotal = $item->getUnitPrice() * $item->getQuantity();
        if ($item->getDiscount() > 0) {
            $itemTotal -= $itemTotal * ($item->getDiscount() / 100);
        }
        return $itemTotal;
    }

    /**
     * Calculate vat amount based on the vat type and given percentage.
     *
     * @param float $vatType
     * @param float $percentage The percentage
     * @return float                   The total IVA
     */
    private function calculateVatAmount(float $vatType, float $percentage): float
    {
        $total = 0;
        $items = $this->getItems();

        if (empty($items)) {
            return $total;
        }

        foreach ($items as $item) {
            if ($item->getApplyPerceptionRG5329() && $item->getVat() == $vatType) {
                $total += $this->calculateItemTotal($item);
            }
        }
        return $total * $percentage / 100;
    }

    private function getPoint(string $associatedReceipt): int
    {
        $associatedReceiptSpace = explode(self::SPACE_SYMBOL, $associatedReceipt);
        $associatedReceiptHyphen = explode(self::HYPHEN_SYMBOL, $associatedReceipt);

        $point = $associatedReceiptHyphen[0];

        if (count($associatedReceiptSpace) === 2) {
            $point = explode(self::HYPHEN_SYMBOL, $associatedReceiptSpace[1])[0];
        }

        return intval($point);
    }

    private function getAssociatedReceiptId(int $userId, ?int $personId, ?string $type, ?string $associatedReceipt): ?int
    {
        if (empty($associatedReceipt)) {
            return null;
        }

        $associatedReceiptHyphen = explode(self::HYPHEN_SYMBOL, $associatedReceipt);

        $receipt = ReceiptRepository::findReceiptByTypes(
            $userId,
            $personId,
            $this->getPoint($associatedReceipt),
            intval($associatedReceiptHyphen[1]),
            $this->getReceiptType($type)
        );

        return $receipt?->IDComprobante;
    }

    private function getReceiptType(string $type): array
    {
        return match ($type) {
            "NCA" => ["FCA", "NDA"],
            "NCB" => ["FCB", "NDB"],
            "NCC" => ["FCC", "NDC"],
            "NCE" => ["FCE", "NDE"],
            "NCM" => ["FCM", "NDM"],
            "NDA" => ["FCA", "NCA"],
            "NDB" => ["FCB", "NCB"],
            "NDC" => ["FCC", "NCC"],
            "NDE" => ["FCE", "NCE"],
            "NDM" => ["FCM", "NCM"],
            default => ["", ""],
        };
    }

}