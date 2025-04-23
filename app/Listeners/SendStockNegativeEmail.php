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
        if (!$this->isOfflineChannel($event->invoiceDTO->getChannelEnum())) {
            return;
        }

        $receiptId = $event->receipt?->IDComprobante;
        $inventoryId = $event->receipt?->IDInventario ?? $event->invoiceDTO->getInventoryId();
        $sellWithoutStock = $event->invoiceDTO->sellWithoutStock();

        if ($event->receipt) {
            $event->invoiceDTO->setItems($event->receipt->receiptDetails);
        }

        $payload = $this->buildPayloadFromItems($event->invoiceDTO->getItems(), $inventoryId, $receiptId);

        $failingConcepts = $this->validateStock($receiptId, $inventoryId, $payload, $sellWithoutStock);

        if (!empty($failingConcepts)) {
            $this->sendStockNegativeEmail($failingConcepts, JWTAuth::user());
        }
    }

    private function isOfflineChannel(ChannelEnum $channelEnum): bool
    {
        return $channelEnum->equals('posoffline');
    }

    private function buildPayloadFromItems(array $items, ?int $inventoryId, ?int $receiptId): array
    {
        $payload = [];
        $conceptsRepository = resolve(ConceptsRepository::class);
        foreach ($items as $item) {
            $detail = $item->toArray();
            if ($detail['IDConcepto'] === null) {
                continue;
            }

            $concept = $conceptsRepository->getNonServiceConceptById($detail['IDConcepto']);
            if (empty($concept)) {
                continue;
            }

            $payload[] = $this->buildPayload(
                $concept,
                $inventoryId,
                $receiptId,
                $detail['Cantidad'],
                $detail['Concepto'],
                $detail['IDConcepto']
            );
        }

        return $payload;
    }

    private function validateStock(?int $receiptId, ?int $inventoryId, array $payload, bool $sellWithoutStock): array
    {
        return resolve(SaleStockServiceFactory::class)
            ->createStockOperator()
            ->validateStockAvailability($receiptId, $inventoryId, $payload, $sellWithoutStock);
    }

    private function sendStockNegativeEmail(array $failingConcepts, $user): void
    {
        Mail::to($user->Email)->send(new StockNegativeMail($failingConcepts, $user->RazonSocial));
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
