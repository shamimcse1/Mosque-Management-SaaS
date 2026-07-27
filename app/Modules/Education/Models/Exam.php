<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToTenant;

    protected $fillable = ['education_class_id', 'name', 'held_on', 'total_marks'];

    protected $casts = [
        'held_on'     => 'date',
        'total_marks' => 'integer',
    ];

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
