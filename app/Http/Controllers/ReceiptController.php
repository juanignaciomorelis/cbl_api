<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Http\Requests\ReceiptParameterRequest;
use App\Http\Requests\ReceiptRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\ReceiptService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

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
     * @param ReceiptRequest $request The request object containing the receipt data.
     * @return ReceiptResource The created receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while creating the receipt.
     * @throws ContabiliumValidatorException
     */
    public function store(ReceiptRequest $request)
    {
        try {
            $receipt = $this->receiptService->create(JWTAuth::id(), JWTAuth::country(), $request->all());
            $receipt->load([
                'user',
                'currency.currencybase',
                'person',
                'salePoint',
            ]);
            return new ReceiptResource($receipt);
        } catch (ValidationException $exception) {
            throw new ContabiliumValidatorException($exception->validator, $exception->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }

    /**
     * Updates an existing receipt in the system.
     *
     * @param int $receiptId The ID of the receipt to update.
     * @param ReceiptRequest $request The request object containing the updated receipt data.
     * @return ReceiptResource The updated receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while updating the receipt.
     * @throws ContabiliumValidatorException if the validation of the request fails.
     */
    public function update(int $receiptId, ReceiptRequest $request)
    {
        $data = $request->all();
        $data['user_modify'] = JWTAuth::user()->Email;
        $data['modification_date'] = now();
        try {
            $receipt = $this->receiptService->update($receiptId, JWTAuth::id(), JWTAuth::country(), $data);
            $receipt->load([
                'user',
                'currency.currencybase',
                'person',
                'salePoint',
            ]);
            return new ReceiptResource($receipt);
        } catch (ValidationException $exception) {
            throw new ContabiliumValidatorException($exception->validator->errors());
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }
}
