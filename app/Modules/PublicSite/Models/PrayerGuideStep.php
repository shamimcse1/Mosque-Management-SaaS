<?php

namespace App\Modules\PublicSite\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * One step of a mosque's customised public Prayer Guide. When a tenant has no
 * steps, the public page falls back to config/prayer_guide.php.
 */
class PrayerGuideStep extends Model
{
    use BelongsToTenant;

    protected $fillable = ['figure', 'en_name', 'bn_name', 'en_text', 'bn_text', 'sort_order'];

    /** Illustration keys → labels (see resources/views/public/partials/prayer-figure.blade.php). */
    public const FIGURES = [
        'takbir'  => 'Standing — hands raised (Takbir)',
        'qiyam'   => 'Standing — arms folded (Qiyam)',
        'ruku'    => 'Bowing (Ruku)',
        'qawmah'  => 'Standing straight (Qawmah)',
        'sujud'   => 'Prostration (Sujud)',
        'jalsa'   => 'Sitting (Jalsa / Tashahhud)',
        'salam'   => 'Sitting — Salam',
    ];
}
