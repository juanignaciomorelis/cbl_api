<?php

namespace App\Http\Services;

use App\Domain\DTO\Ar\InvoiceTaxesDTO;
use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Enums\AddinsEnum;
use App\Enums\StockMovementTypeEnum;
use App\Events\InvoiceCreatedEvent;
use App\Events\InvoiceCreatingEvent;
use App\Exports\ReceiptDetailedExport;
use App\Exports\ReceiptExport;
use App\Models\Concept;
use App\Models\ConfiguracionUsuario;
use App\Models\Receipt;
use App\Models\ReceiptDetail;
use App\Models\Usuario;
use App\Repositories\Mssql\KardexRepository;
use App\Repositories\Mssql\ReceiptDetailPurchaseImportDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UserConfigRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class ReceiptService extends Service
{

    public function __construct(
        private readonly ReceiptRepository      $receiptRepository,
        private readonly UserConfigRepository   $userConfigRepository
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
     * @return Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
     */
    public function getReceiptsById(int $id): Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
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
     * @return Receipt The created or updated receipt.
     * @throws \Throwable
     */
    public function createOrUpdateReceipt(
        InvoiceDTOInterface $factory,
        Usuario             $user,
        string              $email,
        string              $country,
        Carbon              $planEndDate,
        ?int                $budgetId = null,
        ?int                $receiptId = null
    ): \App\Models\Receipt
    {
        return $this->handleReceiptTransaction(function () use ($factory, $user, $email, $country, $planEndDate, $budgetId, $receiptId) {
            $payload = $factory->toArray();
            $isNew = empty($receiptId);
            $receipt = $receiptId
                ? $this->receiptRepository->getReceiptsById($receiptId)
                : $this->receiptRepository->findExistingInvoice(
                    $payload['Tipo'],
                    $payload['Numero'],
                    $payload['IDPersona'],
                    $payload['IDPuntoVenta'],
                );

            event(new InvoiceCreatingEvent(
                userId: $user->IDUsuario,
                invoiceDTO: $factory,
                receipt: $receipt,
                afterSalesOrderId: $payload['IDPuntoVenta'] ?? null,
                budgetId: $budgetId,
                isNew: $isNew
            ));

            $shouldReprocessToReceiptDate = !empty($receipt) && $payload['FechaComprobante']->gt($receipt->FechaComprobante);
            $reprocessDatePPP = $shouldReprocessToReceiptDate ? $receipt->FechaComprobante : $payload['FechaComprobante'];

            //$notifyAll = $factory->hasSaleOrderChanged();

            $receipt = $this->receiptRepository->saveOrUpdate($payload, $receipt);

            $this->processItems(collect($factory->getItems()), $receipt, $planEndDate, $user, $reprocessDatePPP);
            $this->processTaxes(collect($factory->getTaxes()), $receipt, $factory->getSubtotal());

            event(new InvoiceCreatedEvent($receipt, $user->IDUsuario, $factory->getSalesCondition(), $factory->getChannelEnum()));

            return $receipt->refresh();
        });
    }

    public function excelExport(
        array $queryParams,
        Usuario             $user,
        string              $email,
        string              $country,
    )
    {
        $receipts = $this->receiptRepository->getReceipts(Arr::except($queryParams, 'export_type'))->with([
            'person.province',
            'person.city',
            'seller',
            'saleCondition',
            'inventory',
            'originPos',
            'receiptDetails',
        ]);
        if(isset($queryParams['export_type']) && $queryParams['export_type'] == 'detailed') {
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
     * Handle the receipt transaction.
     *
     * @param Collection $items
     * @param Receipt $receipt
     * @param Carbon $planEndDate
     * @param Usuario $user
     * @param Carbon $reprocessDatePPP
     * @return void The created or updated receipt.
     * @throws \Throwable
     */
    private function processItems(
        Collection $items,
        Receipt    $receipt,
        Carbon     $planEndDate,
        Usuario    $user,
        Carbon     $reprocessDatePPP
    ): void
    {
        $hasCustomsAddin = (new UsuarioAddinRepository(0, ''))
            ->hasAddin($user, AddinsEnum::CustomsImport, $planEndDate);
        $userConfig = $this->userConfigRepository->getInventoryValuation();
        //$quantityDecimals = $this->userConfigRepository->getQuantityDecimals();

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

    /**
     * Process taxes for a receipt
     *
     * @param Collection $taxes
     * @param Receipt $receipt
     * @param float|null $subtotal
     * @return void
     * @throws \Exception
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
     * @throws \Throwable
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

    private function processCorporatePlan(Usuario $user, Receipt $receipt, ?Concept $concept, ?float $quantity, Carbon $reprocessDatePPP): void
    {
        if ($user->isCorporatePlan()) {
            $kardexRepository = resolve(KardexRepository::class);
            $kardexRepository->saveKardex(
                $user->IDUsuario,
                StockMovementTypeEnum::Compra,
                $concept,
                $quantity,
                $receipt->IDComprobante
            );

            $kardexRepository->reprocessPPP($concept?->IDConcepto, $reprocessDatePPP->toDateString());
        }
    }
}