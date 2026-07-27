<?php

namespace App\Modules\Staff\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    use BelongsToTenant;

    protected $fillable = ['staff_id', 'date', 'status', 'note'];

    protected $casts = ['date' => 'date'];

    public const STATUSES = ['present', 'absent', 'leave'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
