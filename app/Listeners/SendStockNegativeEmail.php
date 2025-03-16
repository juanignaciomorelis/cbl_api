<?php

namespace App\Listeners;

use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Enums\ChannelEnum;
use App\Events\InvoiceCreatingEvent;
use App\Mail\StockNegativeMail;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConceptsRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendStockNegativeEmail
{
    /**
     * Handle the event.
     *
     * @param InvoiceCreatingEvent $event
     * @return void
     */
    public function handle(InvoiceCreatingEvent $event)
    {
        if ($event->invoiceDTO->getChannelEnum()->equals('posoffline')) {
            $payload = [];
            if ($event->receipt) {
                $receiptId = $event->receipt->IDComprobante;
                $inventoryId = $event->receipt->IDInventario;
                $event->invoiceDTO->setItems($event->receipt->receiptDetails);
                $sellWithoutStock = $event->invoiceDTO->sellWithoutStock();
            } else {
                $receiptId = null;
                $inventoryId = $event->invoiceDTO->getInventoryId();
                $sellWithoutStock = $event->invoiceDTO->sellWithoutStock();
            }

            foreach ($event->invoiceDTO->getItems() as $item) {
                $detail = $item->toArray();
                if ($detail['IDConcepto'] === null) {
                    continue;
                }
                $concept = resolve(ConceptsRepository::class)->getNonServiceConceptById($detail['IDConcepto']);
                if (empty($concept)) {
                    continue;
                }
                $conceptId = $detail['IDConcepto'];
                $quantity = $detail['Cantidad'];
                $conceptText = $detail['Concepto'];
                $payload = $this->buildPayload($concept, $inventoryId, $receiptId, $quantity, $conceptText, $conceptId);
            }

            $failingConcepts = resolve(SaleStockServiceFactory::class)
                ->createStockOperator()
                ->validateStockAvailability($receiptId, $inventoryId, $payload, $sellWithoutStock);
            $user = JWTAuth::user();
            if (!empty($failingConcepts)) {
                Mail::to($user->Email)->send(new StockNegativeMail($failingConcepts, $user->RazonSocial));
            }
        }
    }

    private function buildPayload($concept, $inventoryId, $receiptId, $quantity, $conceptText, $conceptId): array
    {
        $isPhysicalProduct = $concept->Tipo === "P";

        $payload = [
            'inventoryId' => $inventoryId,
            'receiptId' => $receiptId,
            'quantity' => $quantity,
            'conceptId' => $conceptId,
            'concept' => $conceptText,
            'type' => $concept->Tipo,
        ];

        if (!$isPhysicalProduct) {
            $payload['combo'] = $this->buildComboPayload($concept, $inventoryId, $receiptId, $quantity);
        }

        return [$payload];
    }

    private function buildComboPayload($concept, $inventoryId, $receiptId, $quantity): array
    {
        $comboPayload = [];
        $combos = $concept->combo()
            ->with('item')
            ->whereHas('item', function (Builder $query) {
                $query->where('Tipo', 'P');
            })->get();

        foreach ($combos as $combo) {
            $comboPayload[] = [
                'inventoryId' => $inventoryId,
                'receiptId' => $receiptId,
                'quantity' => (int) $combo->Cantidad * $quantity,
                'conceptId' => $combo->item->IDConcepto,
                'concept' => $combo->item->Codigo,
                'type' => $combo->item->Tipo,
            ];
        }

        return $comboPayload;
    }
}
