<?php

namespace App\Modules\Education\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'assignment_id', 'student_id', 'content', 'attachment_path',
        'submitted_at', 'status', 'marks', 'feedback', 'graded_by',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'marks'        => 'decimal:2',
    ];

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_GRADED    = 'graded';

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
