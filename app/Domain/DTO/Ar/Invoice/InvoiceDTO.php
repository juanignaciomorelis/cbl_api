<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\InvoiceTaxesDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Domain\Strategy\ReceiptDetailFactory;
use App\Enums\ChannelEnum;
use App\Enums\ModeTypeEnum;
use App\Models\Persona;
use App\Models\Receipt;
use App\Models\SaleCondition;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CategoriesRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\PlanDeCuentaRepository;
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
    private bool $cancelInSameCurrency = false;
    private bool $usesFinalPriceWithVAT;
    private ReceiptDetailFactory $detailFactory;
    private bool $applyVat = false;
    private array $items;
    private array $taxes;
    private InvoiceCalculator $calculator;
    private InvoiceFileNameGenerator $fileNameGenerator;

    /**
     * @throws Throwable
     */
    public function __construct(
        private readonly ?Usuario        $user = null,
        private readonly ?string         $country = null,
        private readonly bool            $isMultiCurrency = false,
        private ?Receipt                 $receipt = null,
        private readonly ?SaleCondition  $salesConditionModel = null,
        private readonly ?Persona        $person,
        private readonly array           $payload = [],
        private readonly ?ReceiptHandler $receiptHandler = null,
        private readonly ?VATCalculator  $vatCalculator = null
    )
    {
        $this->buildPayload();
        $this->usesFinalPriceWithVAT = $this->user->usesFinalPriceWithVAT();
        $this->calculator = new InvoiceCalculator($this->vatCalculator);
        $this->fileNameGenerator = new InvoiceFileNameGenerator(new PuntosDeVentaRepository($this->user->IDUsuario, $this->country));

        $priceCalculator = new PriceCalculator;
        $conceptRepository = new ConceptsRepository;
        $categoryRepository = new CategoriesRepository;
        $accountPlanRepository = new PlanDeCuentaRepository;

        $entityService = new InvoiceRelatedEntityService(
            $conceptRepository,
            $categoryRepository,
            $accountPlanRepository
        );

        $this->detailFactory = new ReceiptDetailFactory(
            $priceCalculator,
            $entityService
        );
    }

    // ================= Métodos de construcción =================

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
            "Numero" => $this->receiptHandler->getUpdatedReceiptNumber($this->user->IDUsuario, $this->id, [
                'number' => $this->number,
                'salePointId' => $this->salesPointId,
                'typeReceipt' => $this->type,
                'issue' => $this->issue,
                'mode' => $this->mode,
            ]),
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
            "CancelaEnMismaMoneda" => $this->cancelInSameCurrency,
        ];

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }

    public function setReceipt(Receipt $receipt): void
    {
        $this->receipt = $receipt;
    }

    public function setIssue(bool $issue): void
    {
        $this->issue = $issue;
    }

    public function setObservations(?string $observations): void
    {
        $this->observations = $observations ?? '';
    }

    public function setInventoryId(?int $inventoryId): void
    {
        $this->inventoryId = $inventoryId;
    }

    public function setNumber(?string $number): void
    {
        $this->number = $number;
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

    public function setPersonId(?int $personId): void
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

    public function isCancelInSameCurrency(): bool
    {
        return $this->cancelInSameCurrency;
    }

    public function getPersonId(): ?int
    {
        return $this->personId;
    }

    public function getReceipt(): ?Receipt
    {
        return $this->receipt;
    }

    public function getNumber(): ?string
    {
        return $this->number;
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
        return round($this->calculator->calculateVAT($this->getItems(), $this->detailFactory), 2);
    }

    public function getPerceptionIvaRG5329_15(): float
    {
        return $this->calculator->calculatePerceptionIvaRG5329_15($this->getItems());
    }

    public function getPerceptionIvaRG5329_3(): float
    {
        return $this->calculator->calculatePerceptionIvaRG5329_3($this->getItems());
    }


    public function getPerceptionIIBB(): float
    {
        return round($this->calculator->calculatePerceptionIIBB($this->getSubtotal(), $this->perceptionIIBB), 2);
    }

    public function getVATPerception(): float
    {
        return round($this->calculator->calculateVATPerception($this->getSubtotal(), $this->VATPerception), 2);
    }

    public function getAmountNotRecorded(): float
    {
        return round($this->amountNotRecorded ?? 0.00, 2);
    }

    public function getTotalPerceptions(): float
    {
        return $this->calculator->calculateTotalPerceptions(
            $this->getVATPerception(),
            $this->getPerceptionIIBB(),
            $this->getPerceptionIvaRG5329_15(),
            $this->getPerceptionIvaRG5329_3(),
        );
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
        return $this->calculator->calculateSubtotal($this->getItems(), $this->detailFactory);
    }

    public function getSubTotalWithVAT(): float
    {
        return round($this->calculator->calculateSubtotalWithVAT($this->getItems(), $this->detailFactory), 2);
    }

    public function getTotal(): float
    {
        dd($this->getVAT(),
            $this->getSubTotalWithVAT(),
            $this->getAmountNotRecorded(),
            $this->getVATPerception(),
            $this->getPerceptionIIBB(),
            $this->getInternalTaxes());
        return $this->calculator->calculateTotal(
            $this->getVAT(),
            $this->getSubTotalWithVAT(),
            $this->getAmountNotRecorded(),
            $this->getVATPerception(),
            $this->getPerceptionIIBB(),
            $this->getInternalTaxes()
        );
    }

    public function getTotalBonuses(): float
    {
        return $this->calculator->calculateTotalBonuses($this->getItems());
    }

    public function getVatTotals(): array
    {
        return $this->calculator->calculateVatTotals($this->getItems());
    }

    public function getTotalInternalCost(): float
    {
        return $this->calculator->calculateTotalInternalCost($this->getItems(), $this->detailFactory);
    }

    public function getTotalTaxes(): float
    {
        return $this->calculator->calculateTotalTaxes(
            $this->getAmountNotRecorded(),
            $this->getVATPerception(),
            $this->getPerceptionIIBB(),
            $this->getPerceptionIvaRG5329_15(),
            $this->getPerceptionIvaRG5329_3(),
            $this->applyPerceptionRG5329,
            config('general.perception_iva_rg5329_min')
        );
    }

    public function getNonTaxableAmount(): float
    {
        return $this->calculator->calculateNonTaxableAmount($this->getItems(), $this->detailFactory);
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
            $items[] = $this->detailFactory->createFromArray(
                $item,
                $this->person,
                $this->usesFinalPriceWithVAT,
                $this->user,
                $this->applyVat,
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
        return $this->fileNameGenerator->generatePdfFilename(
            $this->type,
            $this->isMiPyME,
            $this->salesPointId,
            $this->number,
            $this->person,
            $this->user->IDUsuario,
            $this->country
        );
    }

    public function getRemittanceFilename(): string
    {
        return $this->fileNameGenerator->generateRemittanceFilename(
            $this->salesPointId,
            $this->number,
            $this->person,
            $this->user->IDUsuario,
            $this->country
        );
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

    /**
     * @throws Throwable
     */
    private function buildPayload(): void
    {
        $dateTime = now();
        $payload = $this->payload;
        $receiptId = $this->receipt?->IDComprobante ?? null;
        $additionalUserId = $payload['additionalUserId'] ?? $this->receiptHandler->getAdditionalUserId($payload['personId'] ?? null);
        $loggedAdditionalUser = $this->receiptHandler->getLoggedAdditionalUser(JWTAuth::aditionalId());
        $this->id = $receiptId;
        $this->issue = !(is_array($payload['issue'] ?? null) || is_object($payload['issue'] ?? null)) && ($payload['issue'] ?? false);
        $this->applyVat = $payload['applyVat'] ?? false;
        $this->isMiPyME = $payload['isMiPyME'] ?? false;
        $this->cancelInSameCurrency = $payload['cancelInSameCurrency'] ?? false;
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
        $this->number = $payload['number'] ?? null;
        $this->typeConcept = $payload['typeConcept'] ?? 3;
        $this->highDate = !$receiptId ? $dateTime : null;
        $this->sent = $payload['sent'] ?? false;
        $this->amountNotRecorded = $payload['amountNotRecorded'] ?? 0.00;
        $this->VATPerception = $payload['ivaPerception'] ?? 0.00;
        $this->perceptionIIBB = $payload['perceptionIIBB'] ?? 0.00;
        $this->salesConditionId = $payload['saleConditionId'] ?? $this->salesConditionModel?->IDCondicionVenta ?? self::DEFAULT_SALES_CONDITION_ID;
        $this->currencyId = $payload['currencyId'] ?? self::DEFAULT_CURRENCY_ID;
        $this->exchangeRate = $this->getUpdatedExchangeRate(
            $this->id,
            $this->user->IDUsuario,
            isset($payload['exchangeRate']) ? (float) $payload['exchangeRate'] : null,
            $payload['currencyId'] ?? null,
            $this->receipt?->TipoDeCambio ?? null,
            $this->isMultiCurrency
        );
        $this->attributes = $payload['attributes'] ?? null;
        $this->applyPerceptionRG5329 = $payload['applyPerceptionRG5329'] ?? false;
        $this->cae = $payload['cae'] ?? null;
        $this->CAEDate = isset($payload['caeDate']) ? DateParser::parse($payload['caeDate']) : null;
        $this->error = $payload['error'] ?? null;
        $this->processDate = $this->receiptHandler->getUpdatedProcessDate($payload['mode'] ?? null, $payload['typeReceipt'] ?? null, $payload['processDate'] ?? null);
        $this->sendDate = isset($payload['sendDate']) ? DateParser::parse($payload['sendDate']) : null;
        $this->shippingError = $payload['shippingError'] ?? null;
        $this->receivedDate = isset($payload['receivedDate']) ? DateParser::parse($payload['receivedDate']) : null;
        $this->observations = $payload['observations'] ?? '';
        $this->jurisdictionId = $payload['jurisdictionId'] ?? null;
        $this->saleIntegrationId = $payload['saleIntegrationId'] ?? null;
        $this->integrationId = $payload['integrationId'] ?? null;
        $this->userHigh = !$receiptId ? (!empty($loggedAdditionalUser) ? $loggedAdditionalUser->Email : $this->user->Email) : null;
        $this->userModify = $receiptId ? (!empty($loggedAdditionalUser) ? $loggedAdditionalUser->Email : $this->user->Email) : null;
        $this->inventoryId = !empty($payload['inventoryId']) && is_numeric($payload['inventoryId']) ? (int) $payload['inventoryId'] : null;
        $this->remittanceNumber = $payload['remittanceNumber'] ?? null;
        $this->purchaseOrderNumber = $payload['purchaseOrderNumber'] ?? null;
        $this->additionalUserId = $additionalUserId;
        $this->sellerId = (isset($payload['sellerId']) && !is_array($payload['sellerId']) && !is_object($payload['sellerId']))
            ? $payload['sellerId']
            : null;
        $this->commission = $payload['commission'] ?? $this->receiptHandler->getCommission($this->sellerId, $additionalUserId);
        $this->associatedReceiptId = $payload['associatedReceiptId'] ?? $this->receiptHandler->getAssociatedReceiptId($payload['personId'] ?? null, $payload['typeReceipt'] ?? null, $payload['associatedReceipt'] ?? null);
        $this->dateServiceSince = isset($payload['dateServiceSince']) ? DateParser::parse($payload['dateServiceSince']) : null;
        $this->dateServiceTo = isset($payload['dateServiceTo']) ? DateParser::parse($payload['dateServiceTo']) : null;
        $this->externalRef = $payload['externalRef'] ?? null;
        $this->posOriginId = $payload['posOriginId'] ?? null;
        $this->modificationDate = $receiptId ? now() : null;
        $this->VATPerceptionRG53293 = $payload['ivaPerceptionRG53293'] ?? null;
        $this->VATPerceptionRG532915 = $payload['ivaPerceptionRG532915'] ?? null;
        $this->afipObservations = $payload['afipObservations'] ?? null;
        $this->channelEnum = !empty($payload) && !empty($payload['channel'])
            ? ChannelEnum::tryFrom(strtoupper($payload['channel'])) : ChannelEnum::POS_WEB;

        $this->items = $payload['items'] ?? [];
        $this->taxes = $payload['taxes'] ?? [];
        $fceMiPyME = !(is_array($payload['fceMiPYME'] ?? null) || is_object($payload['fceMiPYME'] ?? null)) && ($payload['fceMiPYME'] ?? false);
        if ($fceMiPyME) {
            $this->attributes['esMiPyME'] = true;
        }
    }
}
