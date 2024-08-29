<?php

namespace App\Http\Services;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Repositories\Mssql\ReceiptDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Support\Collection;

class ReceiptService extends Service
{

    public function __construct(
        private ReceiptRepository $receiptRepository,
        private ReceiptDetailRepository $receiptDetailRepository
    )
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
     * Create or update a receipt.
     *
     * @param int $userId The user ID.
     * @param string $email The email.
     * @param string $country The country.
     * @param array $receiptData The receipt data.
     * @param int|null $receiptId The receipt ID (optional).
     * @return \App\Models\Receipt The created or updated receipt.
     * @throws \Exception
     */
    public function createOrUpdateReceipt(
        int $userId,
        string $email,
        string $country,
        array $receiptData,
        ?int $receiptId = null
    ): \App\Models\Receipt
    {
        return $this->handleReceiptTransaction(function() use ($receiptId, $userId, $email, $country, $receiptData) {
            $factory = ReceiptStrategyFactory::create($userId, $email, $country, $receiptId, $receiptData);
            return $this->receiptRepository->saveOrUpdate($factory->toArray(), $receiptId);

            //$this->processItems(collect($factory->getItems()), $receipt);

            /*collect($factory->getTaxes())->each(function($item) use ($receipt) {
                $item->setReceiptId($receipt->id);
                $this->receiptDetailRepository->saveOrUpdate($item->toArray());
            });*/

        });
    }

    /**
     * Handle the receipt transaction.
     *
     * @param Collection $items
     * @param $receipt
     * @return void The created or updated receipt.
     */
    private function processItems(Collection $items, $receipt): void
    {
        $items->isNotEmpty() && $items->each(function($item) use ($receipt) {
            $item->setReceiptId($receipt->id);
            $this->receiptDetailRepository->saveOrUpdate($item->toArray());
        });
    }
}