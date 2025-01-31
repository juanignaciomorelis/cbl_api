<?php

namespace App\Providers;

use App\Events\InvoiceCreatedEvent;
use App\Events\InvoiceCreatingEvent;
use App\Listeners\CreateAutomaticCollection;
use App\Listeners\DeleteReceiptDetailsListener;
use App\Listeners\SendStockNegativeEmail;
use App\Listeners\UnlinkSaleOrdersListener;
use App\Listeners\UpdateBalancesByInvoiceId;
use App\Listeners\UpdateStatusBudgetListener;
use App\Listeners\UpdateStatusSalesOrderListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        InvoiceCreatingEvent::class => [
            UnlinkSaleOrdersListener::class,
            UpdateStatusBudgetListener::class,
            DeleteReceiptDetailsListener::class,
            UpdateBalancesByInvoiceId::class,
            SendStockNegativeEmail::class,
        ],
        InvoiceCreatedEvent::class => [
            UpdateStatusSalesOrderListener::class,
            CreateAutomaticCollection::class,
            //ModifyFCCollectionFromNC::class, //This will be used when the entire collection module is migrated.
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
