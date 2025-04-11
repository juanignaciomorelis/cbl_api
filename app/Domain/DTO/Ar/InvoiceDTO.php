<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\InvoiceTaxesDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Enums\ChannelEnum;
use App\Enums\ModeTypeEnum;
use App\Models\CondicionesVenta;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Traits\ExchangeRateTrait;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class InvoiceDTO implements InvoiceDTOInterface
{
    use ExchangeRateTrait;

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
    private ?DateTime $receiptDate;
    private ?DateTime $expirationDate;
    private ?string $number;
    private ?int $typeConcept;
    private ?DateTime $highDate;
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
    private ?DateTime $CAEDate;
    private ?array $error;
    private ?DateTime $processDate;
    private ?DateTime $sendDate;
    private ?array $shippingError;
    private ?DateTime $receivedDate;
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
    private ?DateTime $dateServiceSince;
    private ?DateTime $dateServiceTo;
    private ?string $externalRef;
    private ?int $posOriginId;
    private ?DateTime $modificationDate;
    private ?int $sellerId;
    private ?float $VATPerceptionRG53293;
    private ?float $VATPerceptionRG532915;
    private ?string $afipObservations;
    private ?ChannelEnum $channelEnum;
    private bool $issue;
    private bool $isMiPyME;
    private $items;
    private $taxes;

    private VATCalculator $vatCalculator;

    private ReceiptHandler $receiptHandler;

    private ?CondicionesVenta $salesConditionModel;

    private ?Receipt $receipt;

    private ?Persona $person;

    /**
     * @throws \Throwable
     */
    public function __construct(
        Usuario                  $user = null,
        private readonly ?string $country = null,
        string                   $email = null,
        int                      $receiptId = null,
        array                    $payload = [],
        VATCalculator            $vatCalculator = null,
        ReceiptHandler           $receiptHandler = null
    )
    {
        $this->receipt = $receiptId
            ? (resolve(ReceiptRepository::class)->getReceiptsById($receiptId) ?? $this->findOrReturnErrorReceipt($payload['typeReceipt'] ?? null, $payload['number'] ?? null, $payload['personId'] ?? null, $payload['salePointId'] ?? null))
            : null;

        $this->person = null;
        if (!empty($payload['personId']) && empty($payload['person'])) {
            $this->person = resolve(PersonaRepository::class)
                ->getById($payload['personId'])
                ->first();
        }
        logger()->info('InvoiceDTO.payload', $payload);
        $this->user = $user;
        $this->vatCalculator = $vatCalculator;
        $this->receiptHandler = $receiptHandler;
        $this->salesConditionModel = $this->receiptHandler->getSalesCondition($payload['saleConditionId'] ?? $payload['saleCondition'] ?? null);
        $additionalUserId = $payload['additionalUserId'] ?? $this->receiptHandler->getAdditionalUserId($payload['personId'] ?? null);
        $this->id = $receiptId;
        $this->issue = $payload['issue'] ?? false;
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
        $this->receiptDate = isset($payload['createdAt']) ? DateParser::parse($payload['createdAt']) : now();
        $this->expirationDate = isset($payload['expirationDate']) ? DateParser::parse($payload['expirationDate']) : now();
        $this->salesCondition = $this->salesConditionModel?->Nombre ?? '';
        $this->number = $this->receiptHandler->getUpdatedReceiptNumber($this->user->IDUsuario, $this->id, Arr::only($payload, ['number', 'salePointId', 'typeReceipt', 'issue', 'mode']));
        $this->typeConcept = $payload['typeConcept'] ?? 3;
        $this->highDate = !$receiptId ? now() : null;
        $this->sent = $payload['sent'] ?? false;
        $this->amountNotRecorded = $payload['amountNotRecorded'] ?? 0.00;
        $this->VATPerception = $payload['ivaPerception'] ?? 0.00;
        $this->perceptionIIBB = $payload['perceptionIIBB'] ?? 0.00;
        $this->salesConditionId = $this->salesConditionModel?->IDCondicionVenta ?? self::DEFAULT_SALES_CONDITION_ID;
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
        $this->userHigh = !$receiptId ? $email : null;
        $this->userModify = $receiptId ? $email : null;
        $this->inventoryId = $payload['inventoryId'] ?? null;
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

    public function getReceiptDate(): ?DateTime
    {
        return $this->receiptDate;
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
            $items[] = new InvoiceDetailDTO(
                $this->user,
                $this->person,
                $this->country,
                $item
            );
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
        $dataConcepts = collect($this->items)->pluck('total', 'conceptId');

        return !$this->doConceptsMatch($receipt->IDOrdenVenta, $this->salesOrderId, $receiptConcepts, $dataConcepts);
    }

    public function hasReceiptOrItemsChanged(Receipt $receipt): bool
    {
        $receiptConcepts = $receipt->receiptDetails?->pluck('Cantidad', 'IDConcepto');
        $dataConcepts = collect($this->items)->pluck('total', 'conceptId');

        return !$this->doConceptsMatch($receipt->IDInventario, $this->inventoryId, $receiptConcepts, $dataConcepts);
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

    private function findOrReturnErrorReceipt(?string $type, ?int $number, ?int $personId, ?int $salePointId): ?Receipt
    {
        if (empty($type) || empty($number) || empty($personId) || empty($salePointId)) {
            return null;
        }

        $existingReceipt = resolve(ReceiptRepository::class)->findExistingInvoice(
            $type,
            $number,
            $personId,
            $salePointId
        );

        return $existingReceipt?->IDComprobante == -1 ? $existingReceipt : null;
    }

}