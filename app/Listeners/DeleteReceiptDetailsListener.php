<?php

namespace App\Listeners;

use App\Events\InvoiceCreatingEvent;

class DeleteReceiptDetailsListener
{
    public function handle(InvoiceCreatingEvent $event): void
    {
        if ($event->receipt) {
            if (!empty($event->receipt->receiptTaxes())) {
                $event->receipt->receiptTaxes()->delete();
            }

            if (!empty($event->receipt->receiptDetails())) {
                $event->receipt->receiptDetails()->delete();
            }
        }
    }
}
