<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Billing\Events\TenantSuspended;
use App\Modules\Notification\Notifications\TenantSuspendedNotification;
use App\Modules\Notification\Support\TenantRecipients;
use Illuminate\Support\Facades\Notification;

class SendSuspensionNotification
{
    public function handle(TenantSuspended $event): void
    {
        Notification::send(
            TenantRecipients::forTenant($event->tenant),
            new TenantSuspendedNotification($event->tenant, $event->reason),
        );
    }
}
