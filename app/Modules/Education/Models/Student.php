<?php

namespace App\Modules\Education\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'education_class_id', 'name', 'registration_no',
        'guardian_name', 'phone', 'email', 'date_of_birth', 'gender',
        'blood_group', 'nationality', 'address', 'medical_info',
        'previous_education', 'admission_date', 'session', 'photo', 'status',
    ];

    protected $casts = [
        'date_of_birth'  => 'date',
        'admission_date' => 'date',
    ];

    public const STATUSES = ['active', 'inactive', 'graduated', 'archived'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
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
