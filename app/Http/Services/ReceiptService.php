<?php

namespace App\Http\Services;

use App\Domain\DTO\Ar\InvoiceTaxesDTO;
use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\AddinsEnum;
use App\Enums\ReceiptTypeEnum;
use App\Enums\StockMovementTypeEnum;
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
use App\Repositories\Mssql\KardexRepository;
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
        private readonly UserConfigRepository $userConfigRepository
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
     * Create or update a receipt.
     *
     * @param InvoiceDTOInterface $factory
     * @param Usuario $user
     * @param string $email The email.
     * @param string $country The country.
     * @param Carbon $planEndDate
     * @param int|null $budgetId
     * @param int|null $receiptId The receipt ID (optional).
     * @param bool $isNew
     * @return Receipt The created or updated receipt.
     * @throws Throwable
     */
    public function createOrUpdateReceipt(
        InvoiceDTOInterface $factory,
        Usuario             $user,
        string              $email,
        string              $country,
        DateTime              $planEndDate,
        ?int                $budgetId = null,
        ?int                $receiptId = null,
        bool                $isNew = true
    ): Receipt
    {
        return $this->handleReceiptTransaction(function () use ($factory, $user, $email, $country, $planEndDate, $budgetId, $receiptId, $isNew) {
            $payload = $factory->toArray();

            $receipt = $receiptId
                ? $this->receiptRepository->getReceiptsById($receiptId)
                : $this->findOrReturnErrorReceipt($payload);

            event(new InvoiceCreatingEvent(
                userId: $user->IDUsuario,
                invoiceDTO: $factory,
                receipt: $receipt,
                afterSalesOrderId: $payload['IDOrdenVenta'] ?? null,
                budgetId: $budgetId,
                isNew: $isNew
            ));

            $shouldReprocessToReceiptDate = !empty($receipt) && DateParser::gt($payload['FechaComprobante'], $receipt->FechaComprobante);
            $reprocessDatePPP = $shouldReprocessToReceiptDate ? $receipt->FechaComprobante : $payload['FechaComprobante'];
            //$notifyAll = $factory->hasSaleOrderChanged();
            $receipt = $this->receiptRepository->saveOrUpdate($payload, $receipt);

            $this->processItems(collect($factory->getItems()), $receipt, $planEndDate, $user, $reprocessDatePPP);
            $this->processTaxes(collect($factory->getTaxes()), $receipt, $factory->getSubtotal());

            event(new InvoiceCreatedEvent(
                $receipt,
                $user->IDUsuario,
                $email,
                $country,
                $factory->getSalesCondition(),
                $factory->getChannelEnum()
            ));

            return $receipt->refresh();
        });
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
        if(isset($queryParams['exportType']) && $queryParams['exportType'] == 'detailed') {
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
        $code = \App\Enums\InvoiceCodeEnum::getCode($receipt->Tipo, $isMiPyme);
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
        DateTime     $planEndDate,
        Usuario    $user,
        DateTime     $reprocessDatePPP
    ): void
    {
        $hasCustomsAddin = (new UsuarioAddinRepository(0, ''))
            ->hasAddin($user, AddinsEnum::CustomsImport, $planEndDate);
        $userConfig = $this->userConfigRepository->getInventoryValuation();
        //$quantityDecimals = $this->userConfigRepository->getQuantityDecimals();

        try {
            if ($items->isNotEmpty()) {
                foreach ($items as $item) {
                    if ($item instanceof InvoiceDetailDTOInterface) {
                        $receiptDetail = !empty($item->getId()) ? ReceiptDetail::query()->find($item->getId()) : new ReceiptDetail();
                        $receiptDetail->fill($item->toArray());
                        $receiptDetail->IDComprobante = $receipt->IDComprobante;
                        $receiptDetail->saveOrFail();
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
        catch (Exception $e) {
            Receipt::destroy($receipt->IDComprobante);
            throw new $e;
        }
    }

    /**
     * Process taxes for a receipt
     *
     * @param Collection $taxes
     * @param Receipt $receipt
     * @param float|null $subtotal
     * @return void
     * @throws Exception
     */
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
            $kardexRepository = resolve(KardexRepository::class);
            $kardexRepository->saveKardex(
                $concept,
                StockMovementTypeEnum::Comprobante,
                $user->IDUsuario,
                $quantity,
                $receipt->IDComprobante
            );

            $kardexRepository->reprocessPPP($concept?->IDConcepto, $reprocessDatePPP->format('Y-m-d'));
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
}