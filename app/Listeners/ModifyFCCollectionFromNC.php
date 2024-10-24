<?php

namespace App\Listeners;

use App\Enums\ReceiptTypeEnum;
use App\Events\InvoiceCreatedEvent;

class ModifyFCCollectionFromNC
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param InvoiceCreatedEvent $event
     * @return void
     */
    public function handle(InvoiceCreatedEvent $event): void
    {
        if ($this->shouldProcessEvent($event)) {
            return;
        }

        //TODO: Implement the logic to modify the FC collection from NC
        //This will be used when the entire collection module is migrated.
    }

    private function shouldProcessEvent(InvoiceCreatedEvent $event): bool
    {
        return $event->channel->equals('posoffline') && !ReceiptTypeEnum::isCreditNote($event->receipt->Tipo);
    }
}
