<?php

namespace App\Events;

use App\Enums\ChannelEnum;
use App\Models\CondicionesVenta;
use App\Models\Receipt;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoiceCreatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(
        public Receipt $receipt,
        public int $userId,
        public string $email,
        public string $country,
        public ?CondicionesVenta $saleCondition,
        public ?ChannelEnum $channel
    )
    {
    }
}
