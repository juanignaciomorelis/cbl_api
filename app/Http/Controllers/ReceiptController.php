<?php

namespace App\Http\Controllers;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Domain\Services\Stock\StockServiceFactory;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\StockMovementTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Requests\ReceiptParameterRequest;
use App\Http\Requests\ReceiptRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\NewReceiptResource;
use App\Http\Services\ReceiptService;
use App\Http\Services\SaleOrderService;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\KardexRepository;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{

    /**
     * @throws \Throwable
     */
    public function __construct(private readonly ReceiptService $receiptService, private readonly SaleOrderService $saleOrderService)
    {
        if (JWTAuth::check()) {
            throw_unless(Gate::forUser(JWTAuth::user())
                ->allows('check-permissions', [2, [35, 36, 37]]), new ContabiliumException('UNAUTHORIZED'));
        }
    }

    public function index(ReceiptParameterRequest $request): ReceiptCollection
    {
        $receipts = $this->receiptService->getReceipts($request->query());
        return new ReceiptCollection($receipts);
    }

    /**
     * Show a receipt by its ID.
     *
     * @param int $id The ID of the receipt.
     * @return NewReceiptResource A collection of receipts.
     */
    public function show(int $id): NewReceiptResource
    {
        $user = JWTAuth::user();
        $email = JWTAuth::emailJwt();
        $country = JWTAuth::country();
        $planEndDate = JWTAuth::planEndDate();
        $receipt = $this->receiptService->getReceiptsById($id);
        return new NewReceiptResource($receipt, $user, $email, $country, $planEndDate);
    }

    /**
     * Stores a new receipt in the system.
     *
     * @param ReceiptRequest $request The request object containing the receipt data.
     * @throws ContabiliumException if an error occurs while creating the receipt.
     * @throws ValidationErrorProcessingException|\Throwable
     */
    public function store(ReceiptRequest $request)
    {
        $user = JWTAuth::user();
        $email = JWTAuth::emailJwt();
        $country = JWTAuth::country();
        $planEndDate = JWTAuth::planEndDate();
        try {
            $factory = $this->createReceiptFactory($request, $user, $email, $country, $planEndDate);
            $service = StockServiceFactory::handle(SaleStockServiceFactory::class);

            $this->updateSalesOrderReservations($service, $user, $request->input('sales_order_id'), 'Guardar. EsNuevo:S');

            $receipt = $this->receiptService->createOrUpdateReceipt(
                $factory,
                $user,
                $email,
                $country,
                $planEndDate,
                $request->input('budget_id')
            );

            //$this->createStockModifier($service, $user, $receipt, 'Venta stock');

            return response(new NewReceiptResource($receipt, $user, $email, $country, $planEndDate), Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }

    /**
     * Updates an existing receipt in the system.
     *
     * @param int $receiptId The ID of the receipt to update.
     * @param ReceiptRequest $request The request object containing the updated receipt data.
     * @return NewReceiptResource The updated receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while updating the receipt.
     * @throws ValidationErrorProcessingException|\Throwable
     */
    public function update(int $receiptId, ReceiptRequest $request)
    {
        $user = JWTAuth::user();
        $email = JWTAuth::emailJwt();
        $country = JWTAuth::country();
        $planEndDate = JWTAuth::planEndDate();

        try {
            if ($user->isCorporatePlan()) {
                resolve(KardexRepository::class)->deleteKardexReg($receiptId);
            }

            $factory = $this->createReceiptFactory($request, $user, $email, $country, $planEndDate, $receiptId);
            $service = StockServiceFactory::handle(SaleStockServiceFactory::class);
            $this->updateSalesOrderReservations($service, $user, $request->input('sales_order_id'), 'Guardar. EsNuevo:N');

            $receipt = $this->receiptService->createOrUpdateReceipt(
                $factory,
                $user,
                $email,
                $country,
                $planEndDate,
                $request->input('budget_id'),
                $receiptId
            );

            //$conceptChange = $factory->hasReceiptOrItemsChanged($receipt);
            //$salesOrderChange = $factory->hasSaleOrderOrItemsChanged($receipt);

            //$this->createStockModifier($service, $user, $receipt, 'Anulación venta stock', $conceptChange, $salesOrderChange, false, false);
            //$this->createStockModifier($service, $user, $receipt, 'Modificacion venta stock', $conceptChange, $salesOrderChange, false);

            return new NewReceiptResource($receipt, $user, $email, $country, $planEndDate);
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }

    /**
     * @throws \Throwable
     */
    private function updateSalesOrderReservations($service, $user, $salesOrderId, $description)
    {
        if (!empty($salesOrderId)) {
            $this->saleOrderService->updateReservations($service, $user, $salesOrderId, $description, false);
        }
    }

    /**
     * @throws \Throwable
     */
    private function createReceiptFactory($request, $user, $email, $country, $planEndDate, $receiptId = null)
    {
        return ReceiptStrategyFactory::create($user, $email, $country, $planEndDate, $request->only($this->getFields()), $receiptId);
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
        $service->createStockModifier()->modify(
            user: $user,
            model: $model,
            description: $description,
            movementType: StockMovementTypeEnum::Comprobante,
            conceptChange: $conceptChange,
            salesOrderChange: $salesOrderChange,
            isAddition: $isAddition,
            isNew: $isNew
        );
    }

    /**
     * Obtener los campos requeridos para construir el payload.
     *
     * @return array
     */
    private function getFields(): array
    {
        return [
            'user_id',
            'sales_point_id',
            'person_id',
            'recipient_type',
            'document_type',
            'document_number',
            'mode',
            'channel',
            'type',
            'receipt_date',
            'expiration_date',
            'total_net_amount',
            'total_gross_amount',
            'number',
            'type_concept',
            'sent',
            'balance',
            'amount_not_recorded',
            'vat_perception',
            'perception_iibb',
            'currency_id',
            'exchange_rate',
            'apply_perception_rg5329',
            'high_date',
            'process_date',
            'sales_condition_id',
            'sales_condition',
            'attributes',
            'cae',
            'cae_date',
            'error',
            'send_date',
            'shipping_error',
            'received_date',
            'observations',
            'jurisdiction_id',
            'user_high',
            'user_modify',
            'sale_integration_id',
            'integration_id',
            'inventory_id',
            'remittance_number',
            'purchase_order_number',
            'additional_user_id',
            'commission',
            'sales_order_id',
            'associated_receipt',
            'date_service_since',
            'date_service_to',
            'external_ref',
            'pos_origin_id',
            'modification_date',
            'seller_id',
            'vat_perception_rg53293',
            'vat_perception_rg532915',
            'afip_observations',
            'fceMiPYME',
            'items',
            'taxes',
        ];
    }
}
