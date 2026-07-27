<?php

namespace App\Modules\Audit\Concerns;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Support\Str;

/**
 * Add to any model whose changes should be written to the audit trail.
 * Records create / update / delete with the changed attributes and the acting
 * user. Override auditLabel() to control how a record is described in the log.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => $model->recordActivity('created', $model->getAttributes()));
        static::updated(fn ($model) => $model->recordActivity('updated', $model->getChanges()));
        static::deleted(fn ($model) => $model->recordActivity('deleted', []));
    }

    public function auditLabel(): string
    {
        return $this->name ?? $this->title ?? $this->deceased_name
            ?? $this->groom_name ?? $this->number ?? '#'.$this->getKey();
    }

    protected function recordActivity(string $action, array $properties): void
    {
        // Never log the audit rows themselves, or noise like timestamps.
        unset($properties['updated_at'], $properties['created_at'], $properties['id'], $properties['tenant_id']);

        $user = auth()->user();

        AuditLog::create([
            'user_id'       => $user?->getKey(),
            'user_name'     => $user?->name,
            'action'        => $action,
            'subject_type'  => class_basename(static::class),
            'subject_id'    => $this->getKey(),
            'subject_label' => Str::limit((string) $this->auditLabel(), 120),
            'properties'    => $properties ?: null,
            'ip'            => request()->ip(),
        ]);
    }
}
