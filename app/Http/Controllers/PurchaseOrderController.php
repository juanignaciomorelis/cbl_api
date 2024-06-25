<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseOrderParameterRequest;
use App\Http\Requests\ReceiptParameterRequest;

use App\Http\Resources\Collection\PurchaseOrderCollection;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\PurchaseOrderService;
use App\Exceptions\ContabiliumException;
use Illuminate\Http\Request;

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