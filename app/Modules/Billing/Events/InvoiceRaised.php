<?php

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a new invoice is generated. The Notification module listens for
 * this to alert the tenant's admins — Billing stays unaware of notifications.
 */
class InvoiceRaised
{
    use Dispatchable;

    public function __construct(public Invoice $invoice) {}
}
