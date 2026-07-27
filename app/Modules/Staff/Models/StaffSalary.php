<?php

namespace App\Modules\Staff\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSalary extends Model
{
    use BelongsToTenant;

    protected $fillable = ['staff_id', 'period', 'amount', 'method', 'paid_at', 'note'];

    protected $casts = [
        'amount'  => 'decimal:2',
        'paid_at' => 'date',
    ];

    public const METHODS = ['cash', 'bank'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
