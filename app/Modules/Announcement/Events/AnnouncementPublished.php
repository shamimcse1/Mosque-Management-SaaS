<?php

namespace App\Modules\Announcement\Events;

use App\Modules\Announcement\Models\Announcement;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when an announcement is published with the "notify" option. The
 * Notification module listens and alerts the tenant's users — Announcement
 * stays unaware of the notification layer.
 */
class AnnouncementPublished
{
    use Dispatchable;

    public function __construct(public Announcement $announcement) {}
}
