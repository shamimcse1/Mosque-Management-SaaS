<?php

namespace App\Modules\Prayer\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A per-date manual override of one or more prayer times. Any null column falls
 * back to the calculated value, so an admin can nudge just Fajr for Ramadan
 * without re-entering the whole day.
 */
class PrayerTimeOverride extends Model
{
    use BelongsToTenant;

    protected $fillable = ['date', 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];

    protected $casts = ['date' => 'date'];

    public const PRAYERS = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];
}
