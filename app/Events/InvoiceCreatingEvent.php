<?php

namespace App\Events;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoiceCreatingEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(
        public int   $userId,
        public InvoiceDTOInterface $invoiceDTO,
        public ?Receipt $receipt = null,
        public ?int $afterSalesOrderId = null,
        public ?int $budgetId = null,
        public bool $isNew = true
    )
    {
    }
}
