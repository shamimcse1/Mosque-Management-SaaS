<?php

namespace App\Modules\Event\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'title', 'type', 'description', 'location', 'starts_at', 'ends_at', 'capacity', 'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'capacity'  => 'integer',
    ];

    public const TYPES = ['lecture', 'khutbah', 'ramadan', 'eid', 'youth', 'community'];
    public const STATUSES = ['draft', 'published', 'cancelled'];

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function isFull(): bool
    {
        return $this->capacity !== null
            && $this->registrations()->count() >= $this->capacity;
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null
            ? null
            : max(0, $this->capacity - $this->registrations()->count());
    }
}
