<?php

namespace App\Modules\Staff\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StaffLeave extends Model
{
    use BelongsToTenant;

    protected $fillable = ['staff_id', 'type', 'start_date', 'end_date', 'status', 'reason'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public const TYPES    = ['casual', 'sick', 'annual', 'unpaid'];
    public const STATUSES = ['pending', 'approved', 'rejected'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /** Inclusive day count of the leave. */
    public function days(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }
}
