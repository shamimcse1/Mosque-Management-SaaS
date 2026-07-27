<?php

namespace App\Modules\Notification\Notifications;

use App\Modules\Billing\Models\Invoice;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerts a tenant admin that a new invoice is awaiting payment.
 *
 * Delivered in-app (database) always; email only if the user opted in
 * (User::wantsEmail()). Add `implements ShouldQueue` + `use Queueable` to push
 * delivery onto a worker in production — no other change needed.
 */
class InvoiceGeneratedNotification extends Notification
{
    public function __construct(public Invoice $invoice) {}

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
            ->subject("Invoice {$this->invoice->number} — {$this->invoice->currency} ".number_format((float) $this->invoice->total, 2))
            ->greeting("Assalamu Alaikum {$notifiable->name},")
            ->line("A new invoice ({$this->invoice->number}) for {$this->invoice->currency} ".number_format((float) $this->invoice->total, 2).' is ready.')
            ->line('Due: '.optional($this->invoice->due_at)->format('d M Y'))
            ->action('View & pay', url('/billing/'.$this->invoice->id))
            ->line('Thank you for using our platform.');
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'invoice.generated',
            'invoice_id' => $this->invoice->id,
            'number'     => $this->invoice->number,
            'amount'     => (float) $this->invoice->total,
            'currency'   => $this->invoice->currency,
            'message'    => "Invoice {$this->invoice->number} is awaiting payment.",
            'url'        => '/billing/'.$this->invoice->id,
        ];
    }
}
