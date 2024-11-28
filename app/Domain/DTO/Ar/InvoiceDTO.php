<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\InvoiceTaxesDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Enums\ChannelEnum;
use App\Models\CondicionesVenta;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class InvoiceDTO implements InvoiceDTOInterface
{
    private const VAT_RATE_10_5 = 10.5;
    private const VAT_RATE_1_5 = 1.5;
    private const VAT_RATE_21 = 21;
    private const VAT_RATE_3 = 3;
    private const DEFAULT_CURRENCY_ID = 0;
    private const DEFAULT_SALES_CONDITION_ID = 0;

    private ?int $id;
    private Usuario $user;
    private ?int $salesPointId;
    private ?int $personId;
    private ?string $type;
    private ?string $recipientType;
    private ?string $documentType;
    private ?string $documentNumber;
    private ?string $mode;
    private ?Carbon $receiptDate;
    private ?Carbon $expirationDate;
    private ?string $number;
    private ?int $typeConcept;
    private ?Carbon $highDate;
    private bool $sent;
    private ?float $amountNotRecorded;
    private ?float $VATPerception;
    private ?float $perceptionIIBB;
    private ?int $salesConditionId;
    private ?string $salesCondition;
    private ?int $currencyId;
    private ?float $exchangeRate;
    private ?array $attributes;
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
    private ?ChannelEnum $channelEnum;
    private $items;
    private $taxes;

    private VATCalculator $vatCalculator;

    private ReceiptHandler $receiptHandler;

    private ?CondicionesVenta $salesConditionModel;

    /**
     * @throws \Throwable
     */
    public function __construct(
        Usuario         $user = null,
        private ?string $country = null,
        string          $email = null,
        int             $receiptId = null,
        array           $payload = [],
        VATCalculator   $vatCalculator = null,
        ReceiptHandler  $receiptHandler = null
    )
    {
        $this->user = $user;
        $this->vatCalculator = $vatCalculator;
        $this->receiptHandler = $receiptHandler;
        $this->salesConditionModel = $this->receiptHandler->getSalesCondition($payload['sales_condition_id'] ?? $payload['sales_condition'] ?? null);
        $additionalUserId = $payload['additional_user_id'] ?? $this->receiptHandler->getAdditionalUserId($payload['person_id'] ?? null);
        $this->id = $receiptId;
        $this->salesPointId = $payload['sales_point_id'] ?? null;
        $this->salesOrderId = $payload['sales_order_id'] ?? null;
        $this->personId = $payload['person_id'] ?? null;
        $this->type = $payload['type'] ?? null;
        $this->recipientType = isset($payload['recipient_type']) ? Str::upper($payload['recipient_type']) : null;
        $this->initializeDocumentDetails($payload);
        $this->mode = $this->receiptHandler->getUpdatedMode($payload['type'] ?? null, $payload['mode'] ?? null);
        $this->receiptDate = isset($payload['receipt_date']) ? DateParser::parse($payload['receipt_date']) : now();
        $this->expirationDate = isset($payload['expiration_date']) ? DateParser::parse($payload['expiration_date']) : now();
        $this->salesCondition = $this->salesConditionModel?->Nombre ?? '';
        $this->number = $this->receiptHandler->getUpdatedReceiptNumber($this->user->IDUsuario, $this->id, Arr::only($payload, ['number', 'sales_point_id', 'type',]));
        $this->typeConcept = $payload['type_concept'] ?? null;
        $this->highDate = !$receiptId ? now() : null;
        $this->sent = $payload['sent'] ?? false;
        $this->amountNotRecorded = $payload['amount_not_recorded'] ?? null;
        $this->VATPerception = $payload['vat_perception'] ?? null;
        $this->perceptionIIBB = $payload['perception_iibb'] ?? null;
        $this->salesConditionId = $this->salesConditionModel?->IDCondicionVenta ?? self::DEFAULT_SALES_CONDITION_ID;
        $this->currencyId = $payload['currency_id'] ?? self::DEFAULT_CURRENCY_ID;
        $this->exchangeRate = $this->receiptHandler->getUpdatedExchangeRate($this->id, $this->user->IDUsuario, $payload['exchange_rate'] ?? null, $payload['currency_id'] ?? null);
        $this->attributes = $payload['attributes'] ?? null;
        $this->applyPerceptionRG5329 = $payload['apply_perception_rg5329'] ?? false;
        $this->cae = $payload['cae'] ?? null;
        $this->CAEDate = isset($payload['cae_date']) ? DateParser::parse($payload['cae_date']) : null;
        $this->error = $payload['error'] ?? null;
        $this->processDate = $this->receiptHandler->getUpdatedProcessDate($payload['mode'] ?? null, $payload['type'] ?? null, $payload['process_date'] ?? null);
        $this->sendDate = isset($payload['send_date']) ? DateParser::parse($payload['send_date']) : null;
        $this->shippingError = $payload['shipping_error'] ?? null;
        $this->receivedDate = isset($payload['received_date']) ? DateParser::parse($payload['received_date']) : null;
        $this->observations = $payload['observations'] ?? null;
        $this->jurisdictionId = $payload['jurisdiction_id'] ?? null;
        $this->saleIntegrationId = $payload['sale_integration_id'] ?? null;
        $this->integrationId = $payload['integration_id'] ?? null;
        $this->userHigh = !$receiptId ? $email : null;
        $this->userModify = $receiptId ? $email : null;
        $this->inventoryId = $payload['inventory_id'] ?? $this->receiptHandler->getUpdatedInventory($this->user->IDUsuario);
        $this->remittanceNumber = $payload['remittance_number'] ?? null;
        $this->purchaseOrderNumber = $payload['purchase_order_number'] ?? null;
        $this->additionalUserId = $additionalUserId;
        $this->commission = $payload['commission'] ?? $this->receiptHandler->getCommission($payload['seller_id'] ?? null, $additionalUserId);
        $this->associatedReceiptId = $this->receiptHandler->getAssociatedReceiptId($payload['person_id'] ?? null, $payload['type'] ?? null, $payload['associated_receipt'] ?? null);
        $this->dateServiceSince = isset($payload['date_service_since']) ? DateParser::parse($payload['date_service_since']) : null;
        $this->dateServiceTo = isset($payload['date_service_to']) ? DateParser::parse($payload['date_service_to']) : null;
        $this->externalRef = $payload['external_ref'] ?? null;
        $this->posOriginId = $payload['pos_origin_id'] ?? null;
        $this->modificationDate = $receiptId ? now() : null;
        $this->sellerId = $payload['seller_id'] ?? null;
        $this->VATPerceptionRG53293 = $payload['vat_perception_rg53293'] ?? null;
        $this->VATPerceptionRG532915 = $payload['vat_perception_rg532915'] ?? null;
        $this->afipObservations = $payload['afip_observations'] ?? null;
        $this->channelEnum = !empty($payload) ? ChannelEnum::tryFrom($payload['channel'] ?? null) : null;

        $this->items = $payload['items'] ?? [];
        $this->taxes = $payload['taxes'] ?? [];

        if ($payload['fceMiPyME'] ?? false) {
            $this->attributes['esMiPyME'] = true;
        }
    }

    public function setItems($items): void
    {
        $this->items = $items;
    }

    public function setTaxes($taxes): void
    {
        $this->taxes = $taxes;
    }

    public function setPersonId(int $personId): void
    {
        $this->personId = $personId;
    }

    public function toArray(): array
    {
        $totalNetAmount = $this->getSubTotalWithVAT() + $this->getTotalTaxes();
        $payload = [
            "IDUsuario" => $this->user->IDUsuario,
            "IDPuntoVenta" => $this->salesPointId,
            "IDPersona" => $this->personId,
            "TipoDestinatario" => $this->recipientType,
            "TipoDocumento" => $this->documentType,
            "NroDocumento" => $this->documentNumber,
            "Modo" => $this->mode,
            "Tipo" => $this->type,
            "FechaComprobante" => $this->receiptDate,
            "FechaVencimiento" => $this->expirationDate,
            "ImporteTotalNeto" => $totalNetAmount,
            "ImporteTotalBruto" => $this->getSubtotal(),
            "CondicionVenta" => $this->salesCondition,
            "Numero" => (int)$this->number,
            "TipoConcepto" => $this->typeConcept,
            "FechaAlta" => $this->highDate,
            "Enviada" => $this->sent,
            "Saldo" => $totalNetAmount,
            "ImporteNoGrabado" => $this->amountNotRecorded,
            "PercepcionIVA" => $this->VATPerception,
            "PercepcionIIBB" => $this->perceptionIIBB,
            "IDCondicionVenta" => $this->salesConditionId,
            "IDMoneda" => $this->currencyId,
            "TipoDeCambio" => $this->exchangeRate,
            "Atributos" => $this->attributes ? json_encode($this->attributes) : null,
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
            "UsuarioModifica" => $this->userModify,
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

    public function getVAT(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTOInterface $item) {
            if ($item->getVat() > 0) {
                return $item->getTotalWithVat() - $item->getTotalWithoutVat();
            }

            return 0;
        });
    }

    public function getPerceptionIvaRG5329_15(): float
    {
        return $this->vatCalculator->calculateVatAmount($this->getItems(), self::VAT_RATE_10_5, self::VAT_RATE_1_5);
    }

    public function getPerceptionIvaRG5329_3(): float
    {
        return $this->vatCalculator->calculateVatAmount($this->getItems(), self::VAT_RATE_21, self::VAT_RATE_3);
    }

    public function getPerceptionIIBB(): float
    {
        return $this->perceptionIIBB > 0 ? ($this->getSubtotal() * $this->perceptionIIBB / 100) : 0;
    }

    public function getVATPerception(): float
    {
        return $this->VATPerception > 0 ? ($this->getSubtotal() * $this->VATPerception / 100) : 0;
    }

    public function getTotalPerceptions(): float
    {
        return $this->getVATPerception() + $this->getPerceptionIIBB() + $this->getPerceptionIvaRG5329_15() + $this->getPerceptionIvaRG5329_3();
    }

    public function getInternalTaxes(): float
    {
        $firstTax = collect($this->getTaxes())->first();

        if ($firstTax instanceof InvoiceTaxesDTOInterface) {
            return $firstTax->getAmount();
        }

        return 0;
    }

    public function getSubtotal(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTOInterface $item) {
            return $item->getTotalWithoutVat();
        });
    }

    public function getSubTotalWithVAT(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTOInterface $item) {
            return $item->getTotalWithVat();
        });
    }

    public function getTotal(): float
    {
        return $this->getVAT() + $this->getSubTotal() + $this->amountNotRecorded + $this->getVATPerception() + $this->getPerceptionIIBB() + $this->getInternalTaxes();
    }

    public function getTotalBonuses(): float
    {
        return collect($this->getItems())->sum(function (InvoiceDetailDTOInterface $item) {
            return ($item->getUnitPrice() * $item->getDiscount() / 100);
        });
    }

    public function getVatTotals(): array
    {
        $vatTotals = [];

        foreach ($this->getItems() as $item) {
            $iva = (string)$item->getVat();

            if (!isset($vatTotals[$iva])) {
                $vatTotals[$iva] = 0;
            }

            $vatTotals[$iva] += $item->getUnitPriceWithVat();
        }

        return $vatTotals;
    }

    public function getTotalTaxes(): float
    {
        if (empty($this->items)) {
            return 0;
        }

        $totalRG5329 = $this->getPerceptionIvaRG5329_15() + $this->getPerceptionIvaRG5329_3();
        return $this->getSubtotal() + $this->amountNotRecorded + $this->getVATPerception() + $this->getPerceptionIIBB()
            + ($this->applyPerceptionRG5329 && $totalRG5329 >= config('general.perception_iva_rg5329_min') ? $totalRG5329 : 0);
    }

    public function hasSaleOrderChanged(): bool
    {
        if (empty($this->salesOrderId) || empty($this->getItems())) {
            return false;
        }

        return $this->receiptHandler->hasSaleOrderChanged($this->salesOrderId, collect($this->getItems()));
    }

    public function getSalesCondition(): ?CondicionesVenta
    {
        return $this->salesConditionModel;
    }

    public function getChannelEnum(): ChannelEnum
    {
        return $this->channelEnum ?? ChannelEnum::POS_WEB;
    }

    public function getItems(): array
    {
        $items = [];

        if (empty($this->items)) {
            return $this->items;
        }

        foreach ($this->items as $item) {
            $items[] = new InvoiceDetailDTO($this->user->IDUsuario, $this->country, $item);
        }
        return $items;
    }

    public function getTaxes(): array
    {
        $taxes = [];

        if (empty($this->taxes)) {
            return $this->taxes;
        }

        foreach ($this->taxes as $tax) {
            $taxes[] = new InvoiceTaxesDTO($tax);
        }
        return $taxes;
    }

    public function hasSaleOrderOrItemsChanged(?Receipt $receipt): bool
    {
        if (empty($receipt)) {
            return false;
        }
        $receiptConcepts = $receipt->saleOrder?->saleOrderDetails?->pluck('Cantidad', 'IDConcepto');
        $dataConcepts = collect($this->items)->pluck('quantity', 'concept_id');

        return !$this->doConceptsMatch($receipt->IDOrdenVenta, $this->salesOrderId, $receiptConcepts, $dataConcepts);
    }

    public function hasReceiptOrItemsChanged(Receipt $receipt): bool
    {
        $receiptConcepts = $receipt->receiptDetails?->pluck('Cantidad', 'IDConcepto');
        $dataConcepts = collect($this->items)->pluck('quantity', 'concept_id');

        return !$this->doConceptsMatch($receipt->IDInventario, $this->inventoryId, $receiptConcepts, $dataConcepts);
    }

    private function doConceptsMatch($receiptValue, $dataValue, $receiptConcepts, $dataConcepts): bool
    {
        return $receiptValue === $dataValue && !empty($receiptConcepts) && $receiptConcepts->diffAssoc($dataConcepts)->isEmpty();
    }

    private function initializeDocumentDetails(array $payload): void
    {
        $person = $payload['person'] ?? [];
        $this->documentType = $person['document_type'] ?? null;
        $this->documentNumber = $person['document_number'] ?? null;
    }
}