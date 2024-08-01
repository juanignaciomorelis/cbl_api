<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Support\Arr;

class ReceiptService extends Service
{

    public function __construct(public ReceiptRepository $receiptRepository)
    {
        parent::__construct();
    }

     public function getReceipts(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->receiptRepository->getReceipts($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

    /**
     * Get the receipts by the given ID.
     *
     * @param int $id The ID of the receipt.
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
     */
     public function getReceiptsById($id): \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
     {
         return $this->receiptRepository->getReceiptsById($id);
     }

    /**
     * @param array $payload
     * @return \App\Models\Receipt
     * @throws \Exception
     */
    public function create(array $payload): \App\Models\Receipt
    {
        return $this->receiptRepository->create(Arr::except($payload, ['items']));
    }

    /**
     * Update the receipt by the given ID.
     *
     * @param int $id The ID of the receipt.
     * @param array $payload The data to update the receipt.
     * @return \App\Models\Receipt The updated receipt.
     * @throws \Exception
     */
    public function update(int $id, array $payload): \App\Models\Receipt
    {
        return $this->receiptRepository->update($id, Arr::except($payload, ['items']));
    }
}