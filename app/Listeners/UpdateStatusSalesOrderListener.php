<?php

namespace App\Listeners;

use App\Events\InvoiceCreatedEvent;
use App\Repositories\Mssql\SaleOrderRepository;

class UpdateStatusSalesOrderListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(private readonly SaleOrderRepository $salesOrderRepository)
    {
    }

    /**
     * Handle the event.
     *
     * @param \App\Events\InvoiceCreatedEvent $event
     * @return void
     */
    public function handle(InvoiceCreatedEvent $event): void
    {
        if ($event->receipt->IDOrdenVenta) {
            $this->salesOrderRepository->finalizeSaleOrder($event->user->IDUsuario, $event->receipt->IDOrdenVenta, $event->receipt->IDComprobante);
        }
    }
}
