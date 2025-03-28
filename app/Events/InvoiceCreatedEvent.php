<?php

namespace App\Events;

use App\Enums\ChannelEnum;
use App\Models\CondicionesVenta;
use App\Models\Receipt;
use App\Models\Usuario;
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
        public Usuario $user,
        public string $email,
        public string $country,
        public ?CondicionesVenta $saleCondition,
        public ?ChannelEnum $channel
    )
    {
        dd($this->receipt->fresh());
    }
}
