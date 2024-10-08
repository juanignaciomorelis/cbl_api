<?php

namespace App\Listeners;

use App\Events\InvoiceCreatingEvent;
use App\Repositories\Mssql\SaleOrderRepository;

class UnlinkSaleOrdersListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(private readonly SaleOrderRepository $saleOrderRepository)
    {
    }

    /**
     * Handle the event.
     *
     * @param InvoiceCreatingEvent $event
     * @return void
     */
    public function handle(InvoiceCreatingEvent $event): void
    {
        if ($event->receipt) {
            $this->saleOrderRepository->unlinkOrders(
                $event->receipt->IDOrdenVenta ?? null,
                $event->afterSalesOrderId,
                $event->receipt->IDComprobante ?? null
            );
        }
    }
}
