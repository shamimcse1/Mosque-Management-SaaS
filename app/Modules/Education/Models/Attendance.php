<?php

namespace App\Modules\Education\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToTenant;

    protected $table = 'attendance';

    protected $fillable = [
        'student_id', 'education_class_id', 'section_id', 'date', 'status', 'note', 'marked_by',
    ];

    // `date` is stored and compared as a plain Y-m-d string (normalized on
    // write) so daily upserts match reliably across SQLite and MySQL. No
    // datetime cast — that would store "Y-m-d 00:00:00" and break matching.

    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT  = 'absent';
    public const STATUS_LATE    = 'late';
    public const STATUS_LEAVE   = 'leave';

    public const STATUSES = [
        self::STATUS_PRESENT,
        self::STATUS_ABSENT,
        self::STATUS_LATE,
        self::STATUS_LEAVE,
    ];

    /** Statuses that count as "attended" for percentage calculations. */
    public const ATTENDED = [self::STATUS_PRESENT, self::STATUS_LATE];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
