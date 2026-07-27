<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Announcement\Events\AnnouncementPublished;
use App\Modules\Notification\Notifications\AnnouncementNotification;
use App\Modules\Notification\Support\TenantRecipients;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Notification;

class SendAnnouncementNotification
{
    public function handle(AnnouncementPublished $event): void
    {
        $tenant = Tenant::find($event->announcement->tenant_id);
        if (! $tenant) {
            return;
        }

        Notification::send(
            TenantRecipients::forTenant($tenant),
            new AnnouncementNotification($event->announcement),
        );
    }
}
