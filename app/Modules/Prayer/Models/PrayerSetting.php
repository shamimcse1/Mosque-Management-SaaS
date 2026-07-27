<?php

namespace App\Modules\Prayer\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * One prayer configuration per tenant: location, calculation method, Asr
 * juristic method, per-prayer Iqamah offsets, and the weekly Jummah time.
 */
class PrayerSetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'latitude', 'longitude', 'timezone', 'method', 'asr_factor', 'iqamah_offsets', 'jummah_time',
    ];

    protected $casts = [
        'latitude'       => 'float',
        'longitude'      => 'float',
        'asr_factor'     => 'integer',
        'iqamah_offsets' => 'array',
    ];

    public function offsets(): array
    {
        return $this->iqamah_offsets ?? config('prayer.default_iqamah_offsets');
    }

    public function methodConfig(): array
    {
        return config("prayer.methods.{$this->method}") ?? config('prayer.methods.karachi');
    }
}
