<?php

namespace App\Modules\Member\Models;

use App\Modules\Audit\Concerns\LogsActivity;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A mosque member. Tenant-owned: the BelongsToTenant trait auto-scopes every
 * query to the active tenant and auto-fills tenant_id on create, so nothing in
 * this class or its controllers ever references tenant_id directly.
 */
class Member extends Model
{
    use BelongsToTenant;
    use LogsActivity;

    protected $fillable = [
        'name', 'phone', 'email', 'membership_no', 'address', 'status', 'joined_at',
        'family_id', 'is_volunteer', 'volunteer_role',
    ];

    protected $casts = [
        'joined_at'    => 'date',
        'is_volunteer' => 'boolean',
    ];

    public function family(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_INACTIVE];
    }
}
