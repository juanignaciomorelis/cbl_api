<?php

namespace App\Http\Services;

use App\Domain\DTO\Ar\InvoiceTaxesDTO;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Enums\AddinsEnum;
use App\Enums\StockMovementTypeEnum;
use App\Events\InvoiceCreatedEvent;
use App\Events\InvoiceCreatingEvent;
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
use Illuminate\Support\Collection;

class ReceiptService extends Service
{

    public function __construct(
        private readonly ReceiptRepository      $receiptRepository,
        private readonly UserConfigRepository   $userConfigRepository
    )
    {
        parent::__construct();
    }

    public function getReceipts(array $queryParams = [])
    {
        $this->defaultLimit($queryParams['limit'] ?? null);

        $query = $this->receiptRepository->getReceipts($queryParams);
        if ($queryParams['paginate'] ?? null) {
            return $query->paginate($this->limit);
        }

        return $query->limit((int)$this->limit)->get();
    }

    /**
     * Get the receipts by the given ID.
     *
     * @param int $id The ID of the receipt.
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
     */
    public function getReceiptsById(int $id): \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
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
            $isNew = empty($receiptId);
            $payload = $factory->toArray();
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
                receipt: $receipt,
                afterSalesOrderId: $payload['IDPuntoVenta'] ?? null,
                budgetId: $budgetId,
            ));

            $conceptChange = $factory->hasSaleOrderOrItemsChanged($receipt);
            $shouldReprocessToReceiptDate = !empty($receipt) && $payload['FechaComprobante']->gt($receipt->FechaComprobante);
            $reprocessDatePPP = $shouldReprocessToReceiptDate ? $receipt->FechaComprobante : $payload['FechaComprobante'];

            //$notifyAll = $factory->hasSaleOrderChanged();

            $receipt = $this->receiptRepository->saveOrUpdate($payload, $receipt);

            $this->processItems(collect($factory->getItems()), $receipt, $planEndDate, $user, $reprocessDatePPP, $conceptChange);
            $this->processTaxes(collect($factory->getTaxes()), $receipt, $factory->getSubtotal(), $isNew);

            event(new InvoiceCreatedEvent($receipt, $user->IDUsuario));

            return $receipt->refresh();
        });
    }

    /**
     * Handle the receipt transaction.
     *
     * @param Collection $items
     * @param Receipt $receipt
     * @param Carbon $planEndDate
     * @param Usuario $user
     * @param Carbon $reprocessDatePPP
     * @param bool $conceptChange
     * @return void The created or updated receipt.
     * @throws \Throwable
     */
    private function processItems(
        Collection $items,
        Receipt    $receipt,
        Carbon     $planEndDate,
        Usuario    $user,
        Carbon     $reprocessDatePPP,
        bool       $conceptChange
    ): void
    {
        $hasCustomsAddin = (new UsuarioAddinRepository(0, ''))
            ->hasAddin($user, AddinsEnum::CustomsImport, $planEndDate);
        $userConfig = $this->userConfigRepository->getInventoryValuation();
        $quantityDecimals = $this->userConfigRepository->getQuantityDecimals();

        if (!$conceptChange) {
            $receipt->receiptDetails()->delete();
        }

        if ($items->isNotEmpty()) {
            foreach ($items as $item) {
                $receiptDetail = !empty($item->getId()) ? ReceiptDetail::find($item->getId()) : new ReceiptDetail();
                $receiptDetail->fill($item->toArray());
                $receiptDetail->IDComprobante = $receipt->IDComprobante;
                $receiptDetail->saveOrFail();
                $receiptDetail->load('concept.combo.concept');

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
                    $receiptDetail->concept,
                    $item->getQuantity(),
                    $reprocessDatePPP,
                    $quantityDecimals
                );
            }
        }
    }

    /**
     * Process taxes for a receipt
     *
     * @param Collection $taxes
     * @param Receipt $receipt
     * @param float|null $subtotal
     * @param bool $isNew
     * @return void
     * @throws \Exception
     */
    private function processTaxes(Collection $taxes, Receipt $receipt, ?float $subtotal, bool $isNew): void
    {
        if (!$isNew) {
            $receipt->receiptTaxes()->delete();
        }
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

    private function processCorporatePlan(Usuario $user, Receipt $receipt, ?Concept $concept, ?float $quantity, Carbon $reprocessDatePPP, int $quantityDecimals): void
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