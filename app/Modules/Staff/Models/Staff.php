<?php

namespace App\Modules\Staff\Models;

use App\Modules\Audit\Concerns\LogsActivity;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    use BelongsToTenant;
    use LogsActivity;

    protected $table = 'staff';

    protected $fillable = [
        'name', 'designation', 'phone', 'email', 'monthly_salary', 'joined_at', 'status', 'performance_note',
    ];

    protected $casts = [
        'monthly_salary' => 'decimal:2',
        'joined_at'      => 'date',
    ];

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_INACTIVE];
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(StaffSalary::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(StaffLeave::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }
}
