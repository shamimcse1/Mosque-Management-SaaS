<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationClass extends Model
{
    use BelongsToTenant;

    protected $table = 'education_classes';

    protected $fillable = ['teacher_id', 'name', 'academic_year', 'capacity', 'schedule', 'monthly_fee', 'status'];

    protected $casts = [
        'monthly_fee' => 'decimal:2',
        'capacity'    => 'integer',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** Denormalized roster via students.education_class_id (kept in sync on enroll). */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'education_class_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subject')->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
