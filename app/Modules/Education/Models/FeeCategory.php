<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCategory extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'description', 'default_amount', 'frequency', 'is_active'];

    protected $casts = [
        'default_amount' => 'decimal:2',
        'is_active'      => 'boolean',
    ];

    public const FREQUENCIES = ['monthly', 'one_time', 'annual'];

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }
}
