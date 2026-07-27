<?php

namespace App\Modules\Nikah\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NikahWitness extends Model
{
    use BelongsToTenant;

    protected $fillable = ['nikah_record_id', 'name', 'address', 'side'];

    public const SIDES = ['groom', 'bride'];

    public function nikahRecord(): BelongsTo
    {
        return $this->belongsTo(NikahRecord::class);
    }
}
