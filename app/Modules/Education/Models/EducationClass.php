<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationClass extends Model
{
    use BelongsToTenant;

    protected $table = 'education_classes';

    protected $fillable = ['teacher_id', 'name', 'schedule', 'monthly_fee', 'status'];

    protected $casts = ['monthly_fee' => 'decimal:2'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'education_class_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
