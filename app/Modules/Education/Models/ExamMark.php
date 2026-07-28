<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamMark extends Model
{
    use BelongsToTenant;

    protected $table = 'exam_marks';

    protected $fillable = [
        'exam_id', 'student_id', 'subject_id', 'marks_obtained', 'total_marks', 'grade', 'grade_point',
    ];

    protected $casts = [
        'marks_obtained' => 'decimal:2',
        'total_marks'    => 'integer',
        'grade_point'    => 'decimal:2',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
