<?php

namespace App\Modules\Audit\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A single audit-trail entry. Tenant-scoped (tenant_id auto-filled from context),
 * so a mosque admin sees their own workspace's activity; platform-level actions
 * are recorded with a null tenant_id.
 */
class AuditLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'user_name', 'action', 'subject_type', 'subject_id',
        'subject_label', 'properties', 'ip',
    ];

    protected $casts = ['properties' => 'array'];
}
