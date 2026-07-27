<?php

namespace App\Modules\Asset\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends Model
{
    use BelongsToTenant;

    protected $fillable = ['asset_id', 'performed_on', 'description', 'cost', 'performed_by'];

    protected $casts = [
        'performed_on' => 'date',
        'cost'         => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
