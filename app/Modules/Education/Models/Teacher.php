<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'specialization', 'phone', 'email', 'status'];

    public function classes(): HasMany
    {
        return $this->hasMany(EducationClass::class);
    }
}
