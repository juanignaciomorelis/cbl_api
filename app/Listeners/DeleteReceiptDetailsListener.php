<?php

namespace App\Listeners;

use App\Events\InvoiceCreatingEvent;

class DeleteReceiptDetailsListener
{
    public function handle(InvoiceCreatingEvent $event): void
    {
        if (!$event->isNew) {
            $receipt = $event->receipt;
            $receipt->receiptTaxes()->delete();
            if (!$event->invoiceDTO->hasSaleOrderOrItemsChanged($receipt)) {
                $receipt->receiptDetails()->delete();
            }
        }
    }
}