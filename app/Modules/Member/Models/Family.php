<?php

namespace App\Modules\Member\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Family extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'head_name', 'phone', 'address'];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
