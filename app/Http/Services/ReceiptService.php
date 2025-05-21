<?php

namespace App\Http\Services;

use App\Domain\DTO\Ar\Invoice\InvoiceTaxesDTO;
use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\Services\Net\InvoiceService;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Domain\Services\Stock\StockServiceFactory;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\AddinsEnum;
use App\Enums\InvoiceCodeEnum;
use App\Enums\MoveType;
use App\Enums\ReceiptTypeEnum;
use App\Events\InvoiceCreatedEvent;
use App\Events\InvoiceCreatingEvent;
use App\Exceptions\ContabiliumException;
use App\Exports\ReceiptDetailedExport;
use App\Exports\ReceiptExport;
use App\Models\Concept;
use App\Models\ConfiguracionUsuario;
use App\Models\Receipt;
use App\Models\ReceiptDetail;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CollectionRepository;
use App\Repositories\Mssql\KardexRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptDetailPurchaseImportDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UserConfigRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Utilities\DateParser;
use Carbon\Carbon;
use DateTime;
use Dompdf\Dompdf;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;
use Luecano\NumeroALetras\NumeroALetras;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ReceiptService extends Service
{

    public function __construct(
        private readonly ReceiptRepository    $receiptRepository,
        private readonly UserConfigRepository $userConfigRepository,
        private readonly PersonaRepository    $personaRepository,
        private readonly SaleOrderService     $saleOrderService,
        private readonly SeatService          $seatService,
        private readonly InvoiceService       $invoiceService,
        private readonly ReceiptHandler       $receiptHandler,
        private readonly KardexRepository     $kardexRepository,
    )
    {
        parent::__construct();
    }

    public function getReceipts(array $queryParams = [], $isAdditional = false, $userAdditional = null)
    {
        $this->defaultLimit($queryParams['limit'] ?? null);

        $query = $this->receiptRepository->getReceipts($queryParams, $isAdditional, $userAdditional);
        if ($queryParams['paginate'] ?? null) {
            return $query->paginate($this->limit);
        }

        return $query->limit((int)$this->limit)->get();
    }

    /**
     * Get the receipts by the given ID.
     *
     * @param int $id The ID of the receipt.
     * @return Model|\Illuminate\Database\Eloquent\Collection|Builder|array|null
     */
    public function getReceiptsById(int $id): Model|\Illuminate\Database\Eloquent\Collection|Builder|array|null
    {
        return $this->receiptRepository->getReceiptsById($id);
    }

    /**
     * Creates or updates a receipt for an invoice.
     *
     * This method handles the creation or update of a receipt by processing
     * the given InvoiceDTO, user, and other parameters. It performs a transaction-based
     * operation to ensure data consistency, dispatches necessary events, and updates sales
     * or collections data as required. If the invoice status equals 'F', the receipt is emitted.
     *
     * @param array $payload
     * @param Usuario $user The user performing the operation.
     * @param string $email The email address associated with the operation.
     * @param string $country The country associated with the operation.
     * @param bool $isMultiCurrency
     * @param DateTime $planEndDate The end date of the plan associated with the invoice.
     * @param int|null $budgetId Optional budget ID related to the operation.
     * @param Receipt|null $receipt
     * @return array The created or updated receipt.
     * @throws ContabiliumException
     * @throws Throwable
     */
    public function updateOrCreateReceipt(
        //InvoiceDTOInterface $invoiceDTO,
        array $payload,
        Usuario $user,
        string $email,
        string $country,
        bool $isMultiCurrency,
        DateTime $planEndDate,
        ?int $budgetId = null,
        ?Receipt $receipt = null,
    ): array {
        $isNew = empty($receipt);
        $errors = [];
        $invoiceDTO = $this->createReceiptFactory($payload, compact('user', 'email', 'country'), $isMultiCurrency, $receipt);
        $this->dispatchInvoiceCreatingEvent($invoiceDTO, $user, $receipt, $budgetId, $isNew);

        $stockService = StockServiceFactory::handle(SaleStockServiceFactory::class);
        $receipt = $this->handleReceiptTransaction(
            fn(&$stockModified) => $this->processReceiptTransaction(
                $invoiceDTO, $user, $email, $country, $isMultiCurrency, $planEndDate, $isNew, $receipt, $stockService, $stockModified
            ),
            fn($stockModified) => $this->rollbackStockIfModified($stockModified, $stockService, $user, $receipt)
        );

        $seat = $this->addOrUpdateSaleAndCollections($invoiceDTO, $user, $receipt);

        if ($receipt->Numero > 0 && $invoiceDTO->getIssue() && $invoiceDTO->getMode()->equals('E')) {
            return $this->validateAndHandleReceiptDate($invoiceDTO, $receipt, $errors, $seat);
        }

        return [
            'receipt' => $receipt,
            'emitted' => null,
            'seat' => $seat ?? null,
            'invoiceDTO' => $invoiceDTO,
            'errors' => $errors,
        ];
    }

    public function excelExport(
        array   $queryParams,
        Usuario $user,
        string  $email,
        string  $country,
    )
    {
        $receipts = $this->receiptRepository->getReceipts(Arr::except($queryParams, 'exportType'))->with([
            'person.province',
            'person.city',
            'seller',
            'saleCondition',
            'inventory',
            'originPos',
            'receiptDetails',
        ]);
        if (isset($queryParams['exportType']) && $queryParams['exportType'] == 'detailed') {
            $receipts->with([
                'receiptDetails.category.parent',
                'receiptDetails.accountPlan',
                'receiptDetails.conceptModel',
            ]);
            return Excel::download(new ReceiptDetailedExport(
                $receipts->get(),
                $user,
                $country,
                $email,
            ),
                'receiptsDetailed.xlsx',
                \Maatwebsite\Excel\Excel::XLSX
            );
        }
        return Excel::download(
            new ReceiptExport(
                $receipts->get(),
                $user,
                $country,
                $email,
            ),
            'receipt.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * @throws Exception|Throwable
     */
    public function pdfExport(int $id, Usuario $user, string $email, string $country)
    {
        $receipt = $this->receiptRepository->getReceiptsById($id);

        throw_if(!$receipt, new ContabiliumException('RECEIPT_NOT_FOUND'));

        $attribute = $this->getReceiptAttributes($receipt);
        $factory = $this->createReceiptStrategyFactory($user, $email, $country, $receipt);

        $html = $this->generateReceiptHtml($receipt, $factory, $attribute['isMiPyme']);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return [
            'content' => $dompdf->output(),
            'filename' => $attribute['filename'],
        ];
    }

    public function delete(int $id): void
    {
        $this->receiptRepository->delete($id);
    }

    public function getNextReceiptNumber(string $type, int $userId, int $salePointId): string
    {
        return $this->receiptRepository->getNextReceiptNumber($type, $userId, $salePointId);
    }

    /**
     * @throws Throwable
     */
    public function createCreditNote(
        int $associatedReceiptId,
        ?string $reason,
        Usuario $user,
        string $email,
        string $country,
        bool $isMultiCurrency,
        DateTime $planEndDate,
        bool $issue = false
    ): array
    {
        $associatedReceipt = $this->receiptRepository->getAssociatedReceipt($associatedReceiptId);
        throw_if($associatedReceipt, new ContabiliumException('NC_ALREADY_EXISTS'));
        $receipt = $this->receiptRepository->getIssuedReceiptById($associatedReceiptId);
        if (empty($receipt)) {
            return [];
        }
        $type = ReceiptTypeEnum::getCreditNoteTypeForSaleInvoice($receipt->Tipo, true);
        $payload = [
            "salePointId" => $receipt->IDPuntoVenta,
            "personId" => $receipt->IDPersona,
            "typeReceipt" => $type,
            "recipientType" => $receipt->TipoDestinatario,
            "documentType" => $receipt->TipoDocumento,
            "documentNumber" => $receipt->NroDocumento,
            "mode" => $receipt->Modo,
            "typeConcept" => $receipt->TipoConcepto,
            "amountNotRecorded" => $receipt->ImporteNoGrabado,
            "VATPerception" => $receipt->PercepcionIVA,
            "perceptionIIBB" => $receipt->PercepcionIIBB,
            "saleConditionId" => $receipt->IDCondicionVenta,
            "saleCondition" => $receipt->CondicionVenta,
            "currencyId" => $receipt->IDMoneda,
            "exchangeRate" => $receipt->TipoDeCambio,
            "applyPerceptionRG5329" => $receipt->AplicaPercepcionRG5329,
            "jurisdictionId" => $receipt->IDJurisdiccion,
            "saleIntegrationId" => $receipt->IDIntegracionVenta,
            "integrationId" => $receipt->IDIntegracion,
            "inventoryId" => $receipt->IDInventario,
            "associatedReceiptId" => $associatedReceiptId,
            "sellerId" => $receipt->IDVendedor,
            "commission" => $receipt->Comision,
            "additionalUserId" => $receipt->IDUsuarioAdicional,
            "observations" => $reason ?? "",
            "issue" => $issue,
            "cancelInSameCurrency" => $receipt->CancelaEnMismaMoneda,
            "items" => $receipt->receiptDetails->toArray(),
            "taxes" => $receipt->receiptTaxes->toArray(),
        ];

        if (!empty($receipt->Atributos)) {
            $payload['fceMiPYME'] = json_decode($receipt->Atributos, true)['esMiPyME'];
        }

        return $this->updateOrCreateReceipt(
            $payload,
            $user,
            $email,
            $country,
            $isMultiCurrency,
            $planEndDate
        );
    }

    public function findExistingOrNullReceipt(?string $type, ?int $number, ?int $personId, ?int $salePointId): ?Receipt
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

    /**
     * @throws Throwable
     */
    private function createReceiptFactory(array $payload, array $userData, bool $isMultiCurrency, ?Receipt $receipt): \App\Domain\DTO\InvoiceDTOInterface
    {
        $person = null;
        if (isset($payload['personId']) && !isset($payload['person'])) {
            $person = $this->personaRepository
                ->getById($payload['personId'])
                ->first();
        }

        $saleCondition = $this->receiptHandler->getSalesCondition($payload['saleConditionId'] ?? $payload['saleCondition'] ?? null);

        $factory = ReceiptStrategyFactory::create(
            user: $userData['user'],
            email: $userData['email'],
            country: $userData['country'],
            isMultiCurrency: $isMultiCurrency,
            payload: $payload,
            saleCondition: $saleCondition,
            person: $person,
            receipt: $receipt,
            receiptHandler: $this->receiptHandler,
        );
        return $factory->buildPayload();
    }

    private function validateAndHandleReceiptDate(InvoiceDTOInterface $invoiceDTO, $receipt, array &$errors, $seat): array
    {
        $isReceiptDateValid = $this->validateReceiptDate(
            $invoiceDTO,
            DateParser::parse($receipt->FechaComprobante),
            $receipt->associatedReceipt
        );

        if (!$isReceiptDateValid) {
            $errors[] = $this->handleInvalidReceiptDate($receipt, $errors);
            return [
                'receipt' => $receipt,
                'emitted' => null,
                'seat' => $seat ?? null,
                'invoiceDTO' => $invoiceDTO,
                'errors' => $errors,
            ];
        }
        /*$emitted = $this->invoiceService->emitReceipt($receipt);
        if (!empty($emitted) && !empty($emitted['CAE'])) {
            $this->invoiceService->downloadPdf($receipt->IDComprobante);
        }*/

        return [
            'receipt' => $receipt,
            'emitted' => $this->invoiceService->emitReceipt($receipt),
            'seat' => $seat ?? null,
            'invoiceDTO' => $invoiceDTO,
            'errors' => $errors,
        ];
    }


    private function handleInvalidReceiptDate(Receipt $receipt): array
    {
        $receipt->update(['Numero' => 0]);
        return [
            'code' => 'VALID_RECEIPT_DATE_ERROR',
            'message' => 'No se puede emitir el comprobante con la fecha indicada porque existe una factura posterior. El comprobante se ha guardado como borrador.'
        ];
    }

    private function dispatchInvoiceCreatingEvent(
        InvoiceDTOInterface $invoiceDTO,
        Usuario             $user,
        ?Receipt            $invoice,
        ?int                $budgetId,
        bool                $isNew
    ): void
    {
        event(new InvoiceCreatingEvent(
            userId: $user->IDUsuario,
            invoiceDTO: $invoiceDTO,
            receipt: $invoice,
            afterSalesOrderId: $invoiceDTO->getSaleOrderId(),
            budgetId: $budgetId,
            isNew: $isNew
        ));
    }

    private function processReceiptTransaction(
        InvoiceDTOInterface $invoiceDTO,
        Usuario             $user,
        string              $email,
        string              $country,
        bool                $isMultiCurrency,
        DateTime            $planEndDate,
        bool                $isNew,
        ?Receipt            &$invoice,
                            $stockService,
        bool                &$stockModified
    ): Receipt
    {
        $this->updateSalesOrderReservations($stockService, $user, $invoiceDTO->getSaleOrderId(), 'Guardar. EsNuevo:' . ($isNew ? 'S' : 'N'));

        $receipt = $this->processReceipt($invoice, $invoiceDTO, $planEndDate, $user);
        $invoice = $receipt->refresh();

        $this->handleStockModification($isNew, $stockService, $user, $invoiceDTO, $invoice, $stockModified);

        event(new InvoiceCreatedEvent(
            $invoice,
            $user,
            $email,
            $country,
            $isMultiCurrency,
            $invoiceDTO->getSalesCondition(),
            $invoiceDTO->getChannelEnum()
        ));

        return $invoice;
    }

    private function handleStockModification(
        bool                $isNew,
                            $stockService,
        Usuario             $user,
        InvoiceDTOInterface $invoiceDTO,
        Receipt             $receipt,
        bool                &$stockModified
    ): void
    {
        $isNew
            ? $this->handleNewStock($stockService, $user, $receipt)
            : $this->handleUpdatedStock($stockService, $user, $invoiceDTO, $receipt);
        $stockModified = true;
    }

    private function rollbackStockIfModified(bool $stockModified, $stockService, Usuario $user, ?Receipt $invoice): void
    {
        if ($stockModified) {
            $this->createStockModifier($stockService, $user, $invoice, 'Reversión movimiento de stock', true, true, false);
        }
    }

    /**
     * @throws ContabiliumException
     * @throws Throwable
     */
    private function addOrUpdateSaleAndCollections(InvoiceDTOInterface $invoiceDTO, Usuario $user, Receipt $receipt): ?array
    {
        $response[] = $this->seatService->addOrUpdateSaleEntry($user, $receipt);

        if (($invoiceDTO->getSalesCondition()?->CobranzaAutomatica ?? false) && $invoiceDTO->getChannelEnum()->notEquals('posoffline')) {
            $collection = resolve(CollectionRepository::class)->getCollectionByReceiptId($receipt->IDComprobante);
            $response[] = $this->seatService->addCollectionEntryUnified($user, $collection, ReceiptTypeEnum::isCreditNote($receipt->Tipo));
        }

        return $response;
    }

    /**
     * @throws Throwable
     */
    private function processReceipt(?Receipt $invoice, InvoiceDTOInterface $invoiceDTO, DateTime $planEndDate, Usuario $user): Receipt
    {
        $shouldReprocess = !empty($invoice) && DateParser::gt($invoiceDTO->getReceiptDate(), DateParser::parse($invoice->FechaComprobante));
        $reprocessDate = $shouldReprocess ? DateParser::parse($invoice->FechaComprobante) : $invoiceDTO->getReceiptDate();

        $receipt = $this->receiptRepository->saveOrUpdate($invoiceDTO->toArray(), $invoice);
        $this->processItems(collect($invoiceDTO->getItems()), $receipt, $planEndDate, $user, $reprocessDate);
        $this->processTaxes(collect($invoiceDTO->getTaxes()), $receipt, $invoiceDTO->getSubtotal());

        return $receipt;
    }

    private function handleNewStock($stockService, Usuario $user, Receipt $receipt): void
    {
        $this->createStockModifier($stockService, $user, $receipt, 'Venta stock');
    }

    private function handleUpdatedStock($stockService, Usuario $user, InvoiceDTOInterface $invoiceDTO, Receipt $receipt): void
    {
        $conceptChange = $invoiceDTO->hasReceiptOrItemsChanged($receipt);
        $salesOrderChange = $invoiceDTO->hasSaleOrderOrItemsChanged($receipt);

        $this->createStockModifier($stockService, $user, $receipt, 'Anulación venta stock', $conceptChange, $salesOrderChange, false);
        $this->createStockModifier($stockService, $user, $receipt, 'Modificacion venta stock', $conceptChange, $salesOrderChange, false);
    }


    private function getReceiptAttributes(Receipt $receipt): array
    {
        $filename = $this->getFilename($receipt);
        $attributes = null;
        if ($receipt->Atributos) {
            $attributes = json_decode($this->fixJsonString($receipt->Atributos), true);
        }
        $isMiPyme = !empty($attributes) ? $attributes['esMiPyME'] ?? false : false;

        return compact('filename', 'isMiPyme');
    }

    private function createReceiptStrategyFactory(Usuario $user, string $email, string $country, Receipt $receipt)
    {
        $factory = ReceiptStrategyFactory::create($user, $email, $country);
        $factory->setItems($receipt->receiptDetails ?? []);
        $factory->setTaxes($receipt->receiptTaxes->toArray() ?? []);

        return $factory;
    }

    private function generateReceiptHtml(Receipt $receipt, $factory, bool $isMiPyme): string
    {
        $theme = (JWTAuth::country() == 'ar') ? $receipt->user->TemplateFc : 'default';
        $personalized = !in_array($theme, array_keys(config('receipt.pdf.template')));
        $receiptName = $this->getReceiptName($receipt->Tipo);
        $decimals = $receipt->user->CantidadDecimales ?? 2;
        $total = $factory->getTotal();
        $toText = (new NumeroALetras)->toMoney($total, $decimals);
        $logoFooter = $this->getLogoFooter();
        $logo = $this->getLogo($receipt->user->Logo);
        $code = InvoiceCodeEnum::getCode($receipt->Tipo, $isMiPyme);
        $receiptType = ReceiptTypeEnum::isCotOrNct($receipt->Tipo) ? 'X' : substr($receipt->Tipo, -1);
        //$qr = $this->getQrCode();

        $rowsPerPage = 15;
        $totalRows = count($factory->getItems());
        $totalPages = ceil($totalRows / $rowsPerPage);

        $html = '';

        for ($page = 1; $page <= $totalPages; $page++) {
            $offset = ($page - 1) * $rowsPerPage;

            $html .= view('receipt.pdf', [
                'receipt' => $receipt,
                'factory' => $factory,
                'theme' => $theme,
                'personalized' => $personalized,
                'receiptName' => $receiptName,
                'decimals' => $decimals,
                'logo' => $logo,
                'logoFooter' => $logoFooter,
                'code' => $code,
                'receiptType' => $receiptType,
                //'qr' => $qr,
                'toText' => $toText,
                'isMiPyme' => $isMiPyme,
                'total' => $total,
                'rowsPerPage' => $rowsPerPage,
                'rows' => array_slice($factory->getItems(), $offset, $rowsPerPage),
                'page' => $page,
                'totalPages' => $totalPages
            ])->render();
        }

        return $html;
    }

    private function encodeImageToBase64(string $imagePath, string $mimeType): string
    {
        $imageData = base64_encode(file_get_contents($imagePath));
        return 'data:' . $mimeType . ';base64,' . $imageData;
    }

    private function getLogoFooter(): string
    {
        return $this->encodeImageToBase64(public_path('images/footer-logo.png'), 'image/png');
    }

    private function getQrCode(): string
    {
        return $this->encodeImageToBase64(public_path('images/qr.png'), 'image/jpg');
    }

    private function getLogo(?string $logo): ?string
    {
        if (!App::isLocal() && $logo) {
            $logoUrl = Request::root() . '/files/usuarios/' . $logo;
            $mimeType = mime_content_type(str_replace('-api', '', $logoUrl));
            return $this->encodeImageToBase64($logoUrl, $mimeType);
        }
        return null;
    }

    /**
     * Handle the receipt transaction.
     *
     * @param Collection $items
     * @param Receipt $receipt
     * @param Carbon $planEndDate
     * @param Usuario $user
     * @param Carbon $reprocessDatePPP
     * @return void The created or updated receipt.
     * @throws Throwable
     */
    private function processItems(
        Collection $items,
        Receipt    $receipt,
        DateTime   $planEndDate,
        Usuario    $user,
        DateTime   $reprocessDatePPP
    ): void
    {
        $hasCustomsAddin = (new UsuarioAddinRepository)->hasAddin($user, AddinsEnum::CustomsImport, $planEndDate);
        $userConfig = $this->userConfigRepository->getInventoryValuation();
        //$quantityDecimals = $this->userConfigRepository->getQuantityDecimals();

        if ($items->isNotEmpty()) {
            foreach ($items as $item) {
                if ($item instanceof InvoiceDetailDTOInterface) {
                    $receiptDetail = $receipt->receiptDetails()
                        ->create($item->toArray());
                    $receiptDetail->load('conceptModel.combo.concept');

                    $this->processCustomsAddin(
                        $receiptDetail,
                        $hasCustomsAddin,
                        $item->getInventoryId(),
                        $item->getConceptId(),
                        $userConfig
                    );

                    $this->processCorporatePlan(
                        $user,
                        $receipt,
                        $receiptDetail->conceptModel,
                        $item->getQuantity(),
                        $reprocessDatePPP
                    );
                }
            }
        }
    }

    private function processTaxes(Collection $taxes, Receipt $receipt, ?float $subtotal): void
    {
        $taxes->isNotEmpty() && $taxes->each(function (InvoiceTaxesDTO $tax) use ($receipt, $subtotal) {
            $taxModel = $receipt->receiptTaxes();
            $tax->setSubtotal($subtotal);
            !empty($tax->getId())
                ? $taxModel->where('IDTributo', $tax->getId())->update($tax->toArray())
                : $taxModel->create($tax->toArray());
        });
    }

    /**
     * @throws Throwable
     */
    private function processCustomsAddin(
        ReceiptDetail         $receiptDetail,
        bool                  $hasCustomsAddin,
        ?int                  $inventoryId,
        ?int                  $conceptId,
        ?ConfiguracionUsuario $userConfig
    ): void
    {
        if ($hasCustomsAddin && $inventoryId && $conceptId) {
            $data = $this->receiptRepository->linkReceiptDetailPurchasesImportDetail($receiptDetail->receipt, $receiptDetail, $userConfig, $inventoryId);
            resolve(ReceiptDetailPurchaseImportDetailRepository::class)->create($data);
        }
    }

    private function processCorporatePlan(Usuario $user, Receipt $receipt, ?Concept $concept, ?float $quantity, DateTime $reprocessDatePPP): void
    {
        if ($user->isCorporatePlan()) {
            $this->kardexRepository->saveKardex(
                $concept,
                MoveType::Receipt,
                $user->IDUsuario,
                $quantity,
                $receipt
            );

            $this->kardexRepository->reprocessWeightedAveragePrice($concept, $reprocessDatePPP);
        }
    }

    private function getFilename(Receipt $receipt): string
    {
        $point = str_pad($receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
        $number = str_pad($receipt->Numero, 8, '0', STR_PAD_LEFT);

        return str_replace(' ', '_', trim($receipt->person->RazonSocial)) . '_' . $receipt->Tipo . '-' . $point . '-' . $number . '.pdf';
    }

    private function getReceiptName(string $type): string
    {
        if (ReceiptTypeEnum::isCreditNote($type)) {
            return 'Nota de Crédito';
        }

        if (ReceiptTypeEnum::isDebitNote($type)) {
            return 'Nota de Débito';
        }

        if (ReceiptTypeEnum::COT->equals($type)) {
            return 'Documento no válido como factura';
        }

        return 'Factura';
    }

    private function fixJsonString(string $jsonString): string
    {
        $patterns = [
            '/([\{\s,])(\w+)(:)/' => '$1"$2"$3',
            '/:([^:]+)([\},])/U' => ':$1$2'
        ];
        foreach ($patterns as $pattern => $replacement) {
            $jsonString = preg_replace($pattern, $replacement, $jsonString);
        }
        return $jsonString;
    }

    private function findOrReturnErrorReceipt(array $payload): ?Receipt
    {
        $existingReceipt = $this->receiptRepository->findExistingInvoice(
            $payload['Tipo'],
            $payload['Numero'],
            $payload['IDPersona'],
            $payload['IDPuntoVenta']
        );

        return $existingReceipt?->IDComprobante == -1 ? $existingReceipt : null;
    }

    private function updateSalesOrderReservations($service, $user, $salesOrderId, $description)
    {
        if (!empty($salesOrderId)) {
            $this->saleOrderService->updateReservations($service, $user, $salesOrderId, $description, false);
        }
    }

    private function createStockModifier(
        StockServiceFactoryInterface $service,
        Usuario                      $user,
                                     $model,
        string                       $description,
        bool                         $conceptChange = true,
        bool                         $salesOrderChange = false,
        bool                         $isAddition = true,
        bool                         $isNew = true
    ): void
    {
        if (empty($model)) {
            return;
        }

        $service->createStockModifier()->modify(
            user: $user,
            model: $model,
            description: $description,
            movementType: MoveType::Receipt,
            conceptChange: $conceptChange,
            salesOrderChange: $salesOrderChange,
            isAddition: $isAddition,
            isNew: $isNew
        );
    }

    private function validateReceiptDate(
        InvoiceDTOInterface $invoiceDTO,
        DateTime            $receiptDate,
        ?Receipt            $associatedReceipt
    ): bool
    {
        $currentDate = new DateTime;
        $receiptDate->setTime(0, 0);

        $associatedReceiptDate = $associatedReceipt?->FechaComprobante ?? null;

        // Validaciones para MiPyME
        if ($invoiceDTO->isMiPyME() && $invoiceDTO->getIssue()) {
            if (!$this->validateInvoiceMiPyME($invoiceDTO->getReceiptType(), $currentDate, $receiptDate)) {
                return false;
            }

            if (!$this->validateMiPyMEDeCreditDebitNote($invoiceDTO->getReceiptType(), $currentDate, $receiptDate, $associatedReceiptDate)) {
                return false;
            }
        }

        // Validación general para facturas y notas de crédito/débito
        if ($invoiceDTO->getIssue()) {

            if (!$this->validateGeneralLimits($invoiceDTO->getReceiptType(), $currentDate, $receiptDate)) {
                return false;
            }
        }

        return true;
    }

    // Validaciones específicas para MiPyME Factura
    private function validateInvoiceMiPyME(string $receiptType, DateTime $currentDate, DateTime $providedDate): bool
    {
        if (ReceiptTypeEnum::FCA->equals($receiptType)) {
            $from = (clone $currentDate)->modify('-5 days');
            $to = (clone $currentDate)->modify('+1 day');
            $from->setTime(0, 0);
            $to->setTime(0, 0);

            if ($providedDate < $from || $providedDate > $to) {
                return false;
            }
        }

        return true;
    }

    // Validaciones específicas para MiPyME Nota de Crédito/Débito
    private function validateMiPyMEDeCreditDebitNote(
        string    $receiptType,
        DateTime  $currentDate,
        DateTime  $providedDate,
        ?DateTime $associatedReceiptDate
    ): bool
    {
        if (in_array(ReceiptTypeEnum::tryFrom($receiptType), [
            ReceiptTypeEnum::NDA,
            ReceiptTypeEnum::NCA,
        ])) {
            $from = (clone $currentDate)->modify('-5 days');
            $from->setTime(0, 0);

            if (empty($associatedReceiptDate)) {
                return true;
            }

            $associatedReceiptDate->setTime(0, 0);

            if (DateParser::lt($providedDate, $from) || DateParser::lt($providedDate, $associatedReceiptDate)) {
                return false;
            }
        }

        return true;
    }

    // Validación de límites generales para Facturas y Notas de Crédito/Débito
    private function validateGeneralLimits(
        string   $receiptType,
        DateTime $currentDate,
        DateTime $providedDate,
    ): bool
    {
        $lowerLimit = (clone $currentDate)->modify('-10 days');
        $receipt = $this->receiptRepository->getLastReceiptBySalesPointAndType($receiptType);
        if (!empty($receipt)) {
            $lowerLimit = DateParser::parse($receipt->FechaComprobante);
        }
        $lowerLimit->setTime(0, 0);

        // TODO: Validación de la fecha superior deshabilitada por definiciones del PO
        /*$upperLimit = (clone $currentDate)->modify('+10 days');
        $upperLimit->setTime(0, 0);

        if ($providedDate < $lowerLimit || $providedDate > $upperLimit) {
            return false;
        }*/
        return !DateParser::lt($providedDate, $lowerLimit);
    }
}
