<?php

namespace App\Modules\Finance\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'income_category_id', 'source', 'amount', 'currency', 'method', 'reference', 'received_at', 'note',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'received_at' => 'date',
    ];

    public const METHODS = ['cash', 'bank', 'online'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class, 'income_category_id');
    }
}
