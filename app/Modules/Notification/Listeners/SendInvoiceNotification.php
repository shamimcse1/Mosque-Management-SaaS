<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Billing\Events\InvoiceRaised;
use App\Modules\Notification\Notifications\InvoiceGeneratedNotification;
use App\Modules\Notification\Support\TenantRecipients;
use Illuminate\Support\Facades\Notification;

class SendInvoiceNotification
{
    public function handle(InvoiceRaised $event): void
    {
        $tenant = $event->invoice->tenant;
        if (! $tenant) {
            return;
        }

        Notification::send(
            TenantRecipients::forTenant($tenant),
            new InvoiceGeneratedNotification($event->invoice),
        );
    }
}
