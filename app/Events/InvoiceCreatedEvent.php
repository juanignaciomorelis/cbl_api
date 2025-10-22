<?php

namespace App\Events;

use App\Enums\ChannelEnum;
use App\Models\Receipt;
use App\Models\SaleCondition;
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
        public Receipt        $receipt,
        public Usuario        $user,
        public string         $email,
        public string         $country,
        public bool           $isMultiCurrency,
        public ?SaleCondition $saleCondition,
        public ?ChannelEnum   $channel
    )
    {
    }
}
