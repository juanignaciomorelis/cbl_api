<?php

namespace App\Http\Services;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Arr;
use Illuminate\Support\Facades\DB;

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
     * @param int $userId
     * @param string $country
     * @param array $receiptData
     * @return Receipt
     * @throws \Exception|\Throwable
     */
    public function create(int $userId, string $country, array $receiptData): \App\Models\Receipt
    {
        DB::beginTransaction();
        try {
            $payload = ReceiptStrategyFactory::create($userId, $country)->build(Arr::only($receiptData, $this->getFields()));
            $receipt = $this->receiptRepository->save($payload);
            /*$receiptId = $receipt->id;

            if (!empty($detailsData)) {
                foreach ($detailsData as $detail) {
                    //$this->receiptDetailRepository->save($receiptId, $detail);
                }
            }

            if (!empty($taxesData)) {
                foreach ($taxesData as &$tax) {
                    //$this->taxRepository->save($receiptId, $tax);
                }
            }*/

            DB::commit();
            return $receipt;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update the receipt by the given ID.
     *
     * @param int $receiptId The ID of the receipt.
     * @param int $userId
     * @param string $email
     * @param string $country
     * @param array $receiptData
     * @return Receipt The updated receipt.
     * @throws \Throwable
     */
    public function update(int $receiptId, int $userId, string $email, string $country, array $receiptData): \App\Models\Receipt
    {
        $receiptData['user_modify'] = $email;
        $receiptData['modification_date'] = now();
        DB::beginTransaction();
        try {
            $payload = ReceiptStrategyFactory::create($userId, $country)->build(Arr::only($receiptData, $this->getFields()), $receiptId);
            $receipt = $this->receiptRepository->update($receiptId, $payload);

            /*if (!empty($detailsData)) {
                foreach ($detailsData as &$detail) {
                    //$this->receiptDetailRepository->save($receiptId, $detail);
                }
            }

            if (!empty($taxesData)) {
                foreach ($taxesData as &$tax) {
                    //$this->taxRepository->save($receiptId, $tax);
                }
            }*/

            DB::commit();
            return $receipt;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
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
            'fceMiPYME',
        ];
    }
}