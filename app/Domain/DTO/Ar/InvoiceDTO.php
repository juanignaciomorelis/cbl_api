<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\InvoiceTaxesDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Enums\ChannelEnum;
use App\Enums\ModeTypeEnum;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\SaleCondition;
use App\Models\Usuario;
use App\Repositories\Mssql\PuntosDeVentaRepository;
use App\Traits\ExchangeRateTrait;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

class InvoiceDTO implements InvoiceDTOInterface
{
    use ExchangeRateTrait;

    // --- Constantes ---
    private const VAT_RATE_10_5 = 10.5;
    private const VAT_RATE_1_5 = 1.5;
    private const VAT_RATE_21 = 21;
    private const VAT_RATE_3 = 3;
    private const DEFAULT_CURRENCY_ID = 0;
    private const DEFAULT_SALES_CONDITION_ID = 0;

    // Principales (identificadores y básicos)
    private ?int $id = null;
    private ?int $salesPointId = null;
    private ?int $personId = null;
    private ?string $type = null;
    private ?string $recipientType = null;
    private ?string $documentType = null;
    private ?string $documentNumber = null;
    private ?string $mode = null;
    private ?DateTime $receiptDate = null;
    private ?DateTime $expirationDate = null;
    private ?string $number = null;
    private ?int $typeConcept = null;
    private ?DateTime $highDate = null;
    private bool $sent = false;

    // Datos monetarios e impositivos
    private ?float $amountNotRecorded = 0.00;
    private ?float $VATPerception = 0.00;
    private ?float $perceptionIIBB = 0.00;
    private ?float $commission = null;
    private ?float $VATPerceptionRG53293 = null;
    private ?float $VATPerceptionRG532915 = null;
    private ?int $salesConditionId = null;
    private ?string $salesCondition = null;
    private ?int $currencyId = null;
    private ?float $exchangeRate = null;

    // Varios
    private ?array $attributes = null;
    private ?bool $applyPerceptionRG5329 = null;
    private ?string $cae = null;
    private ?DateTime $CAEDate = null;
    private ?array $error = null;
    private ?DateTime $processDate = null;
    private ?DateTime $sendDate = null;
    private ?array $shippingError = null;
    private ?DateTime $receivedDate = null;
    private ?string $observations = null;
    private ?int $jurisdictionId = null;
    private ?string $userHigh = null;
    private ?string $userModify = null;
    private ?int $saleIntegrationId = null;
    private ?int $integrationId = null;
    private ?int $inventoryId = null;
    private ?int $remittanceNumber = null;
    private ?int $purchaseOrderNumber = null;
    private ?int $additionalUserId = null;
    private ?int $salesOrderId = null;
    private ?int $associatedReceiptId = null;
    private ?DateTime $dateServiceSince = null;
    private ?DateTime $dateServiceTo = null;
    private ?string $externalRef = null;
    private ?int $posOriginId = null;
    private ?DateTime $modificationDate = null;
    private ?int $sellerId = null;
    private ?string $afipObservations = null;
    private ?ChannelEnum $channelEnum = null;
    private bool $issue = false;
    private bool $isMiPyME = false;
    private bool $applyVat = false;
    private array $items;
    private array $taxes;

    /**
     * @throws Throwable
     */
    public function __construct(
        private readonly ?Usuario        $user = null,
        private readonly ?string         $country = null,
        private readonly ?string         $email = null,
        private readonly ?SaleCondition $salesConditionModel = null,
        private readonly ?Persona        $person,
        private readonly ?Receipt        $receipt = null,
        private readonly array           $payload = [],
        private readonly ?ReceiptHandler $receiptHandler = null,
        private readonly ?VATCalculator $vatCalculator = null
    )
    {
    }

    // ================= Métodos de construcción =================

    /**
     * @throws Throwable
     */
    public function buildPayload(): self
    {
        $dateTime = now();
        $payload = $this->payload;
        $receiptId = $this->receipt?->IDComprobante ?? null;
        $additionalUserId = $payload['additionalUserId'] ?? $this->receiptHandler->getAdditionalUserId($payload['personId'] ?? null);
        $this->id = $receiptId;
        $this->issue = $payload['issue'] ?? false;
        $this->applyVat = $payload['applyVat'] ?? false;
        $this->isMiPyME = $payload['isMiPyME'] ?? false;
        $this->salesPointId = $payload['salePointId'] ?? null;
        $this->salesOrderId = $payload['saleOrderId'] ?? null;
        $this->personId = $payload['personId'] ?? null;
        $this->type = $payload['typeReceipt'] ?? null;
        $this->recipientType = (($value = $payload['recipientType'] ?? $this->person?->Tipo ?? null) !== null)
            ? Str::upper($value)
            : null;
        $this->initializeDocumentDetails($this->person, $payload);
        $this->mode = $this->receiptHandler->getUpdatedMode($payload['typeReceipt'] ?? null, $payload['mode'] ?? null);
        $this->receiptDate = isset($payload['createdAt']) ? DateParser::parse($payload['createdAt']) : $dateTime;
        $this->expirationDate = isset($payload['expirationDate']) ? DateParser::parse($payload['expirationDate']) : $dateTime->copy()->addDay();
        $this->salesCondition = $payload['saleCondition'] ?? $this->salesConditionModel?->Nombre ?? '';
        $this->number = $this->receiptHandler->getUpdatedReceiptNumber($this->user->IDUsuario, $this->id, Arr::only($payload, ['number', 'salePointId', 'typeReceipt', 'issue', 'mode']));
        $this->typeConcept = $payload['typeConcept'] ?? 3;
        $this->highDate = !$receiptId ? $dateTime : null;
        $this->sent = $payload['sent'] ?? false;
        $this->amountNotRecorded = $payload['amountNotRecorded'] ?? 0.00;
        $this->VATPerception = $payload['ivaPerception'] ?? 0.00;
        $this->perceptionIIBB = $payload['perceptionIIBB'] ?? 0.00;
        $this->salesConditionId = $payload['saleConditionId'] ?? $this->salesConditionModel?->IDCondicionVenta ?? self::DEFAULT_SALES_CONDITION_ID;
        $this->currencyId = $payload['currencyId'] ?? self::DEFAULT_CURRENCY_ID;
        $this->exchangeRate = $this->getUpdatedExchangeRate($this->id, $this->user, $payload['exchangeRate'] ?? null, $payload['currencyId'] ?? null, $this->receipt?->TipoDeCambio ?? null);
        $this->attributes = $payload['attributes'] ?? null;
        $this->applyPerceptionRG5329 = $payload['applyPerceptionRG5329'] ?? false;
        $this->cae = $payload['cae'] ?? null;
        $this->CAEDate = isset($payload['caeDate']) ? DateParser::parse($payload['caeDate']) : null;
        $this->error = $payload['error'] ?? null;
        $this->processDate = $this->receiptHandler->getUpdatedProcessDate($payload['mode'] ?? null, $payload['typeReceipt'] ?? null, $payload['processDate'] ?? null);
        $this->sendDate = isset($payload['sendDate']) ? DateParser::parse($payload['sendDate']) : null;
        $this->shippingError = $payload['shippingError'] ?? null;
        $this->receivedDate = isset($payload['receivedDate']) ? DateParser::parse($payload['receivedDate']) : null;
        $this->observations = $payload['observations'] ?? null;
        $this->jurisdictionId = $payload['jurisdictionId'] ?? null;
        $this->saleIntegrationId = $payload['saleIntegrationId'] ?? null;
        $this->integrationId = $payload['integrationId'] ?? null;
        $this->userHigh = !$receiptId ? $this->email : null;
        $this->userModify = $receiptId ? $this->email : null;
        $this->inventoryId = $payload['inventoryId'];
        $this->remittanceNumber = $payload['remittanceNumber'] ?? null;
        $this->purchaseOrderNumber = $payload['purchaseOrderNumber'] ?? null;
        $this->additionalUserId = $additionalUserId;
        $this->commission = $payload['commission'] ?? $this->receiptHandler->getCommission($payload['sellerId'] ?? null, $additionalUserId);
        $this->associatedReceiptId = $payload['associatedReceiptId'] ?? $this->receiptHandler->getAssociatedReceiptId($payload['personId'] ?? null, $payload['typeReceipt'] ?? null, $payload['associatedReceipt'] ?? null);
        $this->dateServiceSince = isset($payload['dateServiceSince']) ? DateParser::parse($payload['dateServiceSince']) : null;
        $this->dateServiceTo = isset($payload['dateServiceTo']) ? DateParser::parse($payload['dateServiceTo']) : null;
        $this->externalRef = $payload['externalRef'] ?? null;
        $this->posOriginId = $payload['posOriginId'] ?? null;
        $this->modificationDate = $receiptId ? now() : null;
        $this->sellerId = $payload['sellerId'] ?? null;
        $this->VATPerceptionRG53293 = $payload['ivaPerceptionRG53293'] ?? null;
        $this->VATPerceptionRG532915 = $payload['ivaPerceptionRG532915'] ?? null;
        $this->afipObservations = $payload['afipObservations'] ?? null;
        $this->channelEnum = !empty($payload) && !empty($payload['channel'])
            ? ChannelEnum::tryFrom(strtoupper($payload['channel'])) : ChannelEnum::POS_WEB;

        $this->items = $payload['items'] ?? [];
        $this->taxes = $payload['taxes'] ?? [];

        if ($payload['fceMiPYME'] ?? false) {
            $this->attributes['esMiPyME'] = true;
        }

        return $this;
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
            "ImporteTotalNeto" => round($totalNetAmount, 2),
            "ImporteTotalBruto" => round($this->getSubtotal(), 2),
            "CondicionVenta" => $this->salesCondition,
            "Numero" => (int)$this->number,
            "TipoConcepto" => $this->typeConcept,
            "FechaAlta" => $this->highDate,
            "Enviada" => $this->sent,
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
            "Saldo" => $this->salesConditionModel?->CobranzaAutomatica ? 0 : $totalNetAmount,
        ];

        //$payload['Saldo'] = !empty($this->id) ? $totalNetAmount : 0;

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }

    public function setIssue(bool $issue): void
    {
        $this->issue = $issue;
    }

    public function setObservations(?string $observations): void
    {
        $this->observations = $observations ?? '';
    }

    public function getReceiptDate(): ?DateTime
    {
        return $this->receiptDate;
    }

    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    public function setTaxes(array $taxes): void
    {
        $this->taxes = $taxes;
    }

    public function setPersonId(int $personId): void
    {
        $this->personId = $personId;
    }

    public function getMode(): ModeTypeEnum
    {
        return ModeTypeEnum::tryFrom($this->mode);
    }

    public function getIssue(): bool
    {
        return $this->issue;
    }

    public function getSaleOrderId(): ?int
    {
        return $this->salesOrderId;
    }

    public function getSalePointId(): ?int
    {
        return $this->salesPointId;
    }

    public function getReceiptType(): ?string
    {
        return $this->type;
    }

    public function isMiPyME(): bool
    {
        return $this->isMiPyME;
    }

    public function getReceipt(): ?Receipt
    {
        return $this->receipt;
    }

    public function sellWithoutStock(): bool
    {
        return (bool)$this->user->VenderSinStock;
    }

    public function getInventoryId(): ?int
    {
        return $this->inventoryId;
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

    public function getAmountNotRecorded(): float
    {
        return $this->amountNotRecorded ?? 0.00;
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
        return $this->getVAT()
            + $this->getSubTotal()
            + $this->getAmountNotRecorded()
            + $this->getVATPerception()
            + $this->getPerceptionIIBB()
            + $this->getInternalTaxes();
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
        return $this->amountNotRecorded + $this->getVATPerception() + $this->getPerceptionIIBB()
            + ($this->applyPerceptionRG5329 && $totalRG5329 >= config('general.perception_iva_rg5329_min') ? $totalRG5329 : 0);
    }

    public function getNonTaxableAmount(): float
    {
        return collect($this->getItems())
            ->filter(function (InvoiceDetailDTOInterface $item) {
                return $item->getVat() == 0;
            })
            ->sum(function (InvoiceDetailDTOInterface $item) {
                return $item->getTotalWithoutVat();
            });

    }

    public function hasSaleOrderChanged(): bool
    {
        if (empty($this->salesOrderId) || empty($this->getItems())) {
            return false;
        }

        return $this->receiptHandler->hasSaleOrderChanged($this->salesOrderId, collect($this->getItems()));
    }

    public function getSalesCondition(): ?SaleCondition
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
            return $items;
        }

        foreach ($this->items as $item) {
            $items[] = new InvoiceDetailDTO(
                $this->user,
                $this->person,
                $this->country,
                $this->applyVat,
                $item
            );
        }
        return $items;
    }

    public function getTaxes(): array
    {
        $taxes = [];

        if (empty($this->taxes)) {
            return $taxes;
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
        $dataConcepts = collect($this->items)->pluck('total', 'conceptId');

        return !$this->doConceptsMatch($receipt->IDOrdenVenta, $this->salesOrderId, $receiptConcepts, $dataConcepts);
    }

    public function hasReceiptOrItemsChanged(Receipt $receipt): bool
    {
        $receiptConcepts = $receipt->receiptDetails?->pluck('Cantidad', 'IDConcepto');
        $dataConcepts = collect($this->items)->pluck('total', 'conceptId');

        return !$this->doConceptsMatch($receipt->IDInventario, $this->inventoryId, $receiptConcepts, $dataConcepts);
    }

    public function getPdfFilename(): string
    {
        $type = $this->isMiPyME ? $this->type . "_MIPYME-" : $this->type;
        return $this->buildFilename($this->type);
    }

    public function getRemittanceFilename(): string
    {
        return $this->buildFilename('R');
    }

    private function buildFilename(string $typePrefix): string
    {
        $salePointNumber = (new PuntosDeVentaRepository($this->user->IDUsuario, $this->country))->getSalePointById($this->salesPointId);
        $companyName = str_replace(' ', '_', $this->person?->RazonSocial ?? '');
        $formattedSalePoint = str_pad($salePointNumber, 4, '0', STR_PAD_LEFT);
        $formattedNumber = str_pad($this->number, 8, '0', STR_PAD_LEFT);
        return $companyName . '_' . $typePrefix . '-' . $formattedSalePoint . '-' . $formattedNumber . '.pdf';
    }

    private function doConceptsMatch($receiptValue, $dataValue, $receiptConcepts, $dataConcepts): bool
    {
        return $receiptValue === $dataValue && !empty($receiptConcepts) && $receiptConcepts->diffAssoc($dataConcepts)->isEmpty();
    }

    private function initializeDocumentDetails(?Persona $personModel, array $payload): void
    {
        $person = $payload['person'] ?? [];

        $this->documentType = $person['documentType'] ?? $personModel?->TipoDocumento ?? null;
        $this->documentNumber = $person['documentNumber'] ?? $personModel?->NroDocumento ?? null;
    }
}
