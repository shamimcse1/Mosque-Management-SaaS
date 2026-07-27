<?php

namespace App\Modules\Asset\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'category', 'serial_no', 'purchase_date', 'purchase_cost',
        'warranty_until', 'location', 'status', 'notes',
    ];

    protected $casts = [
        'purchase_date'  => 'date',
        'warranty_until' => 'date',
        'purchase_cost'  => 'decimal:2',
    ];

    public const CATEGORIES = [
        'furniture', 'sound_system', 'ac', 'fan', 'cctv', 'generator', 'books', 'computer', 'other',
    ];

    public const STATUSES = ['in_use', 'in_repair', 'retired'];

    public function maintenances(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class);
    }

    public function underWarranty(): bool
    {
        return $this->warranty_until !== null && $this->warranty_until->isFuture();
    }

    /** Purchase cost plus all maintenance spend — the asset's lifetime cost. */
    public function totalCost(): float
    {
        return (float) $this->purchase_cost + (float) $this->maintenances()->sum('cost');
    }
}
