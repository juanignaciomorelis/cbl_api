<?php

namespace App\Listeners;

use App\Events\InvoiceCreatingEvent;
use App\Repositories\Mssql\BudgetRepository;

class UpdateStatusBudgetListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(private readonly BudgetRepository $budgetRepository)
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param InvoiceCreatingEvent $event
     * @return void
     */
    public function handle(InvoiceCreatingEvent $event): void
    {
        if ($event->budgetId) {
            $this->budgetRepository->updateStatus($event->userId, $event->budgetId, 'F');
        }
    }
}
