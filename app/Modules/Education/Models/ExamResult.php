<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    use BelongsToTenant;

    protected $fillable = ['exam_id', 'student_id', 'marks_obtained', 'grade'];

    protected $casts = ['marks_obtained' => 'decimal:2'];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** Letter grade from a percentage (standard madrasah/school scale). */
    public static function gradeFor(float $percent): string
    {
        return match (true) {
            $percent >= 80 => 'A+',
            $percent >= 70 => 'A',
            $percent >= 60 => 'A-',
            $percent >= 50 => 'B',
            $percent >= 40 => 'C',
            $percent >= 33 => 'D',
            default        => 'F',
        };
    }

    /** Grade point from a percentage (Bangladesh GPA-5 scale). */
    public static function pointFor(float $percent): float
    {
        return match (true) {
            $percent >= 80 => 5.0,
            $percent >= 70 => 4.0,
            $percent >= 60 => 3.5,
            $percent >= 50 => 3.0,
            $percent >= 40 => 2.0,
            $percent >= 33 => 1.0,
            default        => 0.0,
        };
    }
}
