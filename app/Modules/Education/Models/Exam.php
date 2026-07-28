<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'education_class_id', 'name', 'session', 'held_on', 'starts_on', 'ends_on', 'total_marks', 'status',
    ];

    protected $casts = [
        'held_on'     => 'date',
        'starts_on'   => 'date',
        'ends_on'     => 'date',
        'total_marks' => 'integer',
    ];

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PUBLISHED = 'published';

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    /** Subjects examined, with per-paper date and totals. */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'exam_subject')
            ->withPivot(['exam_date', 'total_marks', 'pass_marks'])
            ->withTimestamps();
    }

    /** Legacy overall result (one per student) — used by the web module. */
    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /** Per-subject marks — feed the report card + GPA. */
    public function marks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
}
