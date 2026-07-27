<?php

namespace App\Modules\Billing\Models;

use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Audit\Concerns\LogsActivity;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A platform invoice for a tenant's subscription. Tenant-scoped so a tenant
 * sees only its own invoices on its subdomain, while the Super Admin (no tenant
 * context) sees them all.
 */
class Invoice extends Model
{
    use BelongsToTenant;
    use LogsActivity;

    protected $fillable = [
        'subscription_id', 'coupon_id', 'number', 'status', 'currency',
        'subtotal', 'discount', 'total', 'period_start', 'period_end', 'due_at', 'paid_at',
    ];

    protected $casts = [
        'subtotal'     => 'decimal:2',
        'discount'     => 'decimal:2',
        'total'        => 'decimal:2',
        'period_start' => 'date',
        'period_end'   => 'date',
        'due_at'       => 'datetime',
        'paid_at'      => 'datetime',
    ];

    public const STATUS_DRAFT   = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID    = 'paid';
    public const STATUS_VOID    = 'void';

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
