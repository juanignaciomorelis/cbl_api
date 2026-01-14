<?php

namespace App\Http\Services;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\InvoiceTaxesDTOInterface;
use App\Domain\Services\Net\InvoiceService;
use App\Domain\Services\Receipt\ReceiptValidationService;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Domain\Services\Stock\StockServiceFactory;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\AddinsEnum;
use App\Enums\InvoiceCodeEnum;
use App\Enums\MoveType;
use App\Enums\ReceiptTypeEnum;
use App\Events\InvoiceCreatingEvent;
use App\Exceptions\ContabiliumException;
use App\Exports\ReceiptDetailedExport;
use App\Exports\ReceiptExport;
use App\Listeners\CreateAutomaticCollection;
use App\Models\CollectionModel;
use App\Models\Concept;
use App\Models\ConfiguracionUsuario;
use App\Models\Receipt;
use App\Models\ReceiptDetail;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\KardexRepository;
use App\Repositories\Mssql\ReceiptDetailPurchaseImportDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\SaleOrderRepository;
use App\Repositories\Mssql\SeatRepository;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Luecano\NumeroALetras\NumeroALetras;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ReceiptService extends Service
{

    public function __construct(
        private readonly ReceiptRepository         $receiptRepository,
        private readonly UserConfigRepository      $userConfigRepository,
        private readonly SaleOrderService          $saleOrderService,
        private readonly SeatService               $seatService,
        private readonly InvoiceService            $invoiceService,
        private readonly KardexRepository          $kardexRepository,
        private readonly ReceiptValidationService  $receiptValidationService,
        private readonly SeatRepository            $seatRepository,
        private readonly CreateAutomaticCollection $automaticCollection,
        private readonly SaleOrderRepository       $salesOrderRepository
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
     * operation to ensure data consistency, dispatches the necessary events, and updates sales
     * or collections data as required. If the invoice status equals 'F', the receipt is emitted.
     *
     * @param InvoiceDTOInterface $invoiceDTO
     * @param Usuario $user The user performing the operation.
     * @param string $country The country associated with the operation.
     * @param bool $isMultiCurrency
     * @param DateTime $planEndDate The end date of the plan associated with the invoice.
     * @param int|null $budgetId Optional budget ID related to the operation.
     * @return array The created or updated receipt.
     * @throws ContabiliumException
     * @throws Throwable
     */
    public function updateOrCreateReceipt(
        InvoiceDTOInterface $invoiceDTO,
        Usuario             $user,
        string              $country,
        bool                $isMultiCurrency,
        DateTime            $planEndDate,
        ?int                $budgetId = null,
    ): array
    {
        $receipt = $invoiceDTO->getReceipt();
        $isNew = empty($invoiceDTO->getReceipt());
        $errors = [];
        $this->dispatchInvoiceCreatingEvent($invoiceDTO, $user->IDUsuario, $receipt, $budgetId, $isNew);

        $stockService = StockServiceFactory::handle(SaleStockServiceFactory::class);

        // Todas las operaciones críticas están dentro de la transacción
        list($receipt, $seat) = $this->handleReceiptTransaction(
            function (&$stockModified) use ($invoiceDTO, $user, $country, $isMultiCurrency, $planEndDate, $isNew, &$receipt, $stockService) {
                list($receipt, $collection) = $this->processReceiptTransaction(
                    $invoiceDTO, $user, $user->Email, $country, $isMultiCurrency, $planEndDate, $isNew, $receipt, $stockService, $stockModified
                );

                $seat = $this->addOrUpdateSaleAndCollections($invoiceDTO, $user, $receipt, $collection);

                return [$receipt, $seat];
            },
            fn($stockModified) => $this->rollbackStockIfModified($stockModified, $stockService, $user, $receipt)
        );

        if ($invoiceDTO->getIssue() && $invoiceDTO->getMode()->equals('E')) {
            return $this->validateAndProcessReceipt($invoiceDTO, $receipt, $errors, $seat);
        }

        return [
            'receipt' => $receipt,
            'emitted' => null,
            'seat' => $seat ?? null,
            'invoiceDTO' => $invoiceDTO,
            'errors' => $errors,
        ];
    }

    /**
     * Deletes a receipt based on the provided ID.
     *
     * @param Usuario $user
     * @param Receipt $receipt
     * @return void
     * @throws ContabiliumException
     * @throws Throwable
     */
    public function delete(Usuario $user, Receipt $receipt): void
    {
        $stockService = StockServiceFactory::handle(SaleStockServiceFactory::class);
        $stockDescription = $this->buildStockDescription($receipt);

        $this->updateSalesOrderReservations($stockService, $user, $receipt->IDOrdenVenta, 'EliminarComprobante');

        if ($user->isCorporatePlan()) {
            $this->kardexRepository->deleteKardex($user->IDUsuario, $receipt->FechaAlta);
        }

        $this->createStockModifier(
            service: $stockService,
            user: $user,
            model: $receipt,
            description: $stockDescription,
            isAddition: false,
        );

        $this->deleteRelatedRecords($receipt->IDComprobante);
    }

    /**
     * Exports receipt data to an Excel file based on the provided query parameters.
     *
     * @param array $queryParams Key-value pairs used to filter and determine the format of the receipt data export.
     * @param Usuario $user The user requesting the export operation.
     * @param string $email The email address to associate with the export operation.
     * @param string $country The country context for the export.
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse The response containing the generated Excel file for download.
     *
     * @throws \Throwable If an error occurs during the export process.
     */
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


    /**
     * Retrieves the next receipt number for the specified type, user, and sale point.
     *
     * @param string $type The type of receipt.
     * @param int $salePointId The ID of the sale point.
     * @return string The next receipt number.
     */
    public function getNextReceiptNumber(string $type, int $salePointId): string
    {
        return $this->receiptRepository->getNextReceiptNumber($type, $salePointId);
    }

    /**
     * Creates a credit note based on the associated receipt and specified parameters.
     *
     * @param int $associatedReceiptId The ID of the receipt associated with the credit note.
     * @param string|null $reason The reason for creating the credit note (optional).
     * @param Usuario $user The user requesting the creation of the credit note.
     * @param string $country The country where the operation is being performed.
     * @param bool $isMultiCurrency Indicates whether the credit note involves multiple currencies.
     * @param DateTime $planEndDate The end date of the relevant plan.
     * @param bool $issue Determines if the credit note should be issued immediately (default: false).
     * @return array The created credit note or an empty array if no associated receipt is found.
     * @throws ContabiliumException
     * @throws Throwable
     */
    public function createCreditNote(
        int      $associatedReceiptId,
        ?string  $reason,
        Usuario  $user,
        string   $country,
        bool     $isMultiCurrency,
        DateTime $planEndDate,
        bool     $issue = false
    ): array
    {
        $receipt = $this->receiptRepository->getReceiptsById($associatedReceiptId);
        if (!ReceiptTypeEnum::isCotOrNct($receipt->Tipo) && empty($receipt->CAE)) {
            return [];
        }

        $dto = ReceiptStrategyFactory::createCreditNoteFromReceipt(
            $associatedReceiptId,
            $receipt,
            $reason,
            $user,
            $country,
            $isMultiCurrency,
            $issue,
        );

        return $this->updateOrCreateReceipt(
            $dto,
            $user,
            $country,
            $isMultiCurrency,
            $planEndDate
        );
    }

    /**
     * Finds an existing receipt based on the provided parameters or returns null if no matching receipt exists.
     *
     * @param string|null $type The type of the receipt.
     * @param int|null $number The number of the receipt.
     * @param int|null $personId The ID of the associated person.
     * @param int|null $salePointId The ID of the sales point.
     *
     * @return Receipt|null The existing receipt object if found and valid, or null otherwise.
     */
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
     * Updates account balances based on the data associated with the specified receipt.
     *
     * @param int $receiptId The ID of the receipt used to update balances.
     *
     * @return void
     */
    public function updateBalancesByReceipts(int $receiptId): void
    {
        $this->receiptRepository->updateBalancesByReceipts($receiptId);
    }

    /**
     * @throws Exception
     */
    private function validateAndProcessReceipt(InvoiceDTOInterface $invoiceDTO, $receipt, array &$errors, $seat): array
    {
        $exchangeRateError = $this->receiptValidationService->validateExchangeRate($receipt->TipoDeCambio, $invoiceDTO->isCancelInSameCurrency());

        if ($exchangeRateError) {
            $errors[] = $exchangeRateError;
        }


        $receiptDateError = $this->receiptValidationService->validateReceiptDate(
            $invoiceDTO,
            DateParser::parse($receipt->FechaComprobante),
            $receipt->associatedReceipt
        );

        if ($receiptDateError) {
            $errors[] = $receiptDateError;
        }

        if (!empty($errors)) {
            return [
                'receipt' => $receipt,
                'emitted' => null,
                'seat' => $seat ?? null,
                'invoiceDTO' => $invoiceDTO,
                'errors' => $errors,
            ];
        }

        $emitted = $this->invoiceService->emitReceipt($receipt);

        if (!empty($emitted) && !empty($emitted['CAE'])) {
            $receiptNumber = explode('-', $emitted['Numero']);
            $invoiceDTO->setNumber($receiptNumber[1]);;
            //$this->invoiceService->downloadPdf($receipt->IDComprobante);
        }
        return [
            'receipt' => $receipt,
            'emitted' => $emitted,
            'seat' => $seat ?? null,
            'invoiceDTO' => $invoiceDTO,
            'errors' => $errors,
        ];
    }

    private function dispatchInvoiceCreatingEvent(
        InvoiceDTOInterface $invoiceDTO,
        int                 $userId,
        ?Receipt            $invoice,
        ?int                $budgetId,
        bool                $isNew
    ): void
    {
        event(new InvoiceCreatingEvent(
            userId: $userId,
            invoiceDTO: $invoiceDTO,
            receipt: $invoice,
            afterSalesOrderId: $invoiceDTO->getSaleOrderId(),
            budgetId: $budgetId,
            isNew: $isNew
        ));
    }

    /**
     * @throws Throwable
     */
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
    ): array
    {
        $this->updateSalesOrderReservations($stockService, $user, $invoiceDTO->getSaleOrderId(), 'Guardar. EsNuevo:' . ($isNew ? 'S' : 'N'));

        $receipt = $this->processReceipt($invoice, $invoiceDTO, $planEndDate, $user);
        $invoice = $receipt->refresh();

        $collection = $this->automaticCollection->handle(
            $invoice,
            $user,
            $email,
            $country,
            $isMultiCurrency,
            $invoiceDTO,
        );

        if ($receipt->IDOrdenVenta) {
            $this->salesOrderRepository->finalizeSaleOrder($user->IDUsuario, $receipt->IDOrdenVenta, $receipt->IDComprobante);
        }

        $this->handleStockModification($isNew, $stockService, $user, $invoiceDTO, $invoice, $stockModified);
        // Retornar un array indexado en lugar de asociativo para que list() funcione de forma robusta
        return [$invoice, $collection];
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
    private function addOrUpdateSaleAndCollections(InvoiceDTOInterface $invoiceDTO, Usuario $user, Receipt $receipt, ?CollectionModel $collectionModel): ?array
    {
        //$response[] = $this->seatService->addOrUpdateSaleEntry($user, $receipt);
        $response = [];
        if (($invoiceDTO->getSalesCondition()?->CobranzaAutomatica ?? false) && $invoiceDTO->getChannelEnum()->notEquals('posoffline')) {
            //$collection = resolve(CollectionRepository::class)->getCollectionByReceiptId($receipt->IDComprobante);
            $response[] = $this->seatService->addCollectionEntryUnified($user, $collectionModel, ReceiptTypeEnum::isCreditNote($receipt->Tipo));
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
        $factory = ReceiptStrategyFactory::create($user, $country);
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
        if (ReceiptTypeEnum::isTypeOfExport($receipt->Tipo)) {
            $taxes->isNotEmpty() && $taxes->each(function (InvoiceTaxesDTOInterface $tax) use ($receipt, $subtotal) {
                if ($tax->getIva() > 0) {
                    $tax->setTaxBase($subtotal);
                    $tax->setDescription("Impuestos Internos");
                    $tax->setType(4);
                }

                $receipt->receiptTaxes()->create($tax->toArray());
            });
        }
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
        if ($user->isCorporatePlan() && !empty($concept)) {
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

    /**
     * @throws Throwable
     */
    private function updateSalesOrderReservations($service, $user, $salesOrderId, $description): void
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

    /**
     * Construye la descripción para el registro de stock
     */
    private function buildStockDescription(Receipt $receipt): string
    {
        return $receipt->Tipo . ' ' . $receipt->Numero . ' ' . $receipt->person->RazonSocial;
    }

    /**
     * Elimina todos los registros relacionados con el recibo
     */
    private function deleteRelatedRecords(int $receiptId): void
    {
        $this->seatRepository->deleteSubscriptionsByKeyAndValue('IDComprobante', $receiptId);
        DB::table('TurnosDetalle')->where('IDComprobante', $receiptId)->delete();
        $this->receiptRepository->delete($receiptId);
    }
}
