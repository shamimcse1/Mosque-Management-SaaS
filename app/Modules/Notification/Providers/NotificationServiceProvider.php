<?php

namespace App\Modules\Notification\Providers;

use App\Modules\Announcement\Events\AnnouncementPublished;
use App\Modules\Billing\Events\InvoiceRaised;
use App\Modules\Billing\Events\TenantSuspended;
use App\Modules\Notification\Listeners\SendAnnouncementNotification;
use App\Modules\Notification\Listeners\SendInvoiceNotification;
use App\Modules\Notification\Listeners\SendSuspensionNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(InvoiceRaised::class, SendInvoiceNotification::class);
        Event::listen(TenantSuspended::class, SendSuspensionNotification::class);
        Event::listen(AnnouncementPublished::class, SendAnnouncementNotification::class);
    }
}
