<?php

namespace App\Modules\Notification\Notifications;

use App\Modules\Announcement\Models\Announcement;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class AnnouncementNotification extends Notification
{
    public function __construct(public Announcement $announcement) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return $notifiable->wantsEmail()
            ? ['database', 'mail']
            : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Announcement: '.$this->announcement->title)
            ->greeting("Assalamu Alaikum {$notifiable->name},")
            ->line($this->announcement->title)
            ->line($this->announcement->body);
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type'            => 'announcement.published',
            'announcement_id' => $this->announcement->id,
            'title'           => $this->announcement->title,
            'message'         => Str::limit($this->announcement->title, 80),
            'url'             => '/announcements',
        ];
    }
}
