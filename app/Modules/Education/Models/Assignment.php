<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'education_class_id', 'section_id', 'subject_id', 'teacher_id',
        'title', 'description', 'attachment_path', 'total_marks', 'due_at', 'status',
    ];

    protected $casts = ['due_at' => 'datetime'];

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
