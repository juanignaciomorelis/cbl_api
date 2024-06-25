<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseOrderParameterRequest;
use App\Http\Resources\Collection\PurchaseOrderCollection;
use App\Http\Services\PurchaseOrderService;

class PurchaseOrderController extends Controller
{
    private PurchaseOrderService $purchaseOrderService;

    public function __construct(PurchaseOrderService $purchaseOrderService)
    {
        $this->purchaseOrderService = $purchaseOrderService;
    }

    public function index(PurchaseOrderParameterRequest $request)
    {
        $purchaseOrder = $this->purchaseOrderService->getAll($request->query());
        return new PurchaseOrderCollection($purchaseOrder);
    }

}