<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeePayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['student_id', 'period', 'amount', 'method', 'paid_at'];

    protected $casts = [
        'amount'  => 'decimal:2',
        'paid_at' => 'date',
    ];

    public const METHODS = ['cash', 'bank'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
