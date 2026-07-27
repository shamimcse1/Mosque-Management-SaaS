<?php

namespace App\Modules\Notification\Notifications;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantSuspendedNotification extends Notification
{
    public function __construct(public Tenant $tenant, public string $reason = 'overdue') {}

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
            ->subject("{$this->tenant->name} workspace suspended")
            ->greeting("Assalamu Alaikum {$notifiable->name},")
            ->line("Your workspace “{$this->tenant->name}” has been suspended ({$this->reason}).")
            ->line('Please settle any outstanding invoice to restore access.')
            ->action('Go to billing', url('/billing'));
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type'      => 'tenant.suspended',
            'tenant_id' => $this->tenant->id,
            'reason'    => $this->reason,
            'message'   => "Workspace “{$this->tenant->name}” was suspended ({$this->reason}).",
            'url'       => '/billing',
        ];
    }
}
