<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptParameterRequest;

use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\ReceiptService;
use App\Exceptions\ContabiliumException;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    private ReceiptService $receiptService;

    public function __construct(ReceiptService $receiptService)
    {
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
}