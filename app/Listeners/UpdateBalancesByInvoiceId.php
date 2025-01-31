<?php

namespace App\Listeners;

use App\Events\InvoiceCreatingEvent;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\Transactions;
use Illuminate\Support\Facades\DB;

class UpdateBalancesByInvoiceId
{

    /**
     * Handle the event.
     *
     * @param InvoiceCreatingEvent $event
     * @return void
     * @throws ContabiliumException
     */
    public function handle(InvoiceCreatingEvent $event): void
    {
        if (!$event->isNew && $event->receipt) {
            //Transactions::runProcedure("exec dbo.ActualizarSaldosPorComprobante ?", [$event->receipt->IDComprobante]);
        }
    }
}
