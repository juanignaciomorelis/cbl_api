<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptParameterRequest;

use App\Http\Resources\Collection\ReceiptCollection;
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

    public function index(ReceiptParameterRequest $request)
    {
        $receipts = $this->receiptService->getReceipts($request->query());
        return new ReceiptCollection($receipts);
    }

}