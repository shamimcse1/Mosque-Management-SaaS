<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'education_class_id', 'name', 'guardian_name', 'phone', 'date_of_birth', 'status',
    ];

    protected $casts = ['date_of_birth' => 'date'];

    public const STATUSES = ['active', 'inactive', 'graduated'];

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function fees(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
