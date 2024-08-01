<?php

namespace App\Http\Controllers;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Exceptions\ContabiliumException;
use App\Http\Requests\ReceiptParameterRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\ReceiptService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{
    private ReceiptService $receiptService;

    public function __construct(ReceiptService $receiptService)
    {
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [35, 36, 37]]), new ContabiliumException('UNAUTHORIZED'));
        $this->receiptService = $receiptService;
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
     * @return ReceiptResource A collection of receipts.
     */
    public function show($id): ReceiptResource
    {
        return new ReceiptResource($this->receiptService->getReceiptsById($id));
    }

    /**
     * Stores a new receipt in the system.
     *
     * @param Request $request The request object containing the receipt data.
     * @return ReceiptResource The created receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while creating the receipt.
     */
    public function store(Request $request)
    {
        $userId = JWTAuth::id();
        $country = JWTAuth::country();
        try {
            $payload = ReceiptStrategyFactory::create($userId, $country)->build($request->only($this->getFields()));
            $receipt = $this->receiptService->create($payload);
            return new ReceiptResource($receipt);
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }

    /**
     * Update a receipt by its ID.
     *
     * @param int $id
     * @param Request $request
     * @return ReceiptResource
     * @throws ContabiliumException
     */
    public function update(int $id, Request $request)
    {
        $userId = JWTAuth::id();
        $country = JWTAuth::country();
        try {
            $payload = ReceiptStrategyFactory::create($userId, $country)->build($request->only($this->getFields()));
            $receipt = $this->receiptService->update($id, $payload);
            return new ReceiptResource($receipt);
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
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
            'id_jurisdiction',
            'user_high',
            'user_modify',
            'id_sale_integration',
            'integration_id',
            'inventory_id',
            'remittance_number',
            'purchase_order_number',
            'additional_user_id',
            'commission',
            'sales_order_id',
            'associated_receipt_id',
            'date_service_since',
            'date_service_to',
            'external_ref',
            'pos_origin_id',
            'modification_date',
            'seller_id',
            'vat_perception_rg53293',
            'vat_perception_rg532915',
            'afip_observations',
            'items',
        ];
    }
}