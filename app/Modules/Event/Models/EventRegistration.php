<?php

namespace App\Modules\Event\Models;

use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'member_id', 'name', 'phone', 'attended'];

    protected $casts = ['attended' => 'boolean'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
