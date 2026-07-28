<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's enrollment into a class/section (table: class_students).
 */
class Enrollment extends Model
{
    use BelongsToTenant;

    protected $table = 'class_students';

    protected $fillable = [
        'student_id', 'education_class_id', 'section_id',
        'roll_no', 'session', 'status', 'enrolled_at',
    ];

    protected $casts = ['enrolled_at' => 'date'];

    public const STATUS_ENROLLED    = 'enrolled';
    public const STATUS_TRANSFERRED = 'transferred';
    public const STATUS_LEFT        = 'left';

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
