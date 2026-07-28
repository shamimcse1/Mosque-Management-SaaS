<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFee extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'student_id', 'fee_category_id', 'title', 'amount', 'due_date', 'period', 'status', 'notes',
    ];

    protected $casts = [
        'amount'   => 'decimal:2',
        'due_date' => 'date',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID    = 'paid';
    public const STATUS_WAIVED  = 'waived';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'fee_category_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function balance(): float
    {
        return max(0, (float) $this->amount - $this->paidAmount());
    }

    /** Recompute status from the payment total (unless the fee was waived). */
    public function recomputeStatus(): void
    {
        if ($this->status === self::STATUS_WAIVED) {
            return;
        }

        $paid = $this->paidAmount();

        $this->status = match (true) {
            $paid <= 0                      => self::STATUS_PENDING,
            $paid < (float) $this->amount   => self::STATUS_PARTIAL,
            default                         => self::STATUS_PAID,
        };
        $this->save();
    }
}
