<?php

namespace App\Modules\Education\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToTenant;

    // Distinct from the Billing module's `payments` table.
    protected $table = 'student_fee_payments';

    protected $fillable = [
        'student_fee_id', 'receipt_no', 'amount', 'method', 'reference', 'paid_at', 'received_by',
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'paid_at' => 'date',
    ];

    public const METHODS = ['cash', 'bank', 'mobile', 'card'];

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
