<?php

namespace App\Modules\Nikah\Models;

use App\Modules\Audit\Concerns\LogsActivity;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NikahRecord extends Model
{
    use BelongsToTenant;
    use LogsActivity;

    protected $fillable = [
        'certificate_no', 'groom_name', 'groom_father', 'bride_name', 'bride_father',
        'mahr', 'registrar', 'location', 'nikah_date', 'status', 'notes',
    ];

    protected $casts = [
        'mahr'       => 'decimal:2',
        'nikah_date' => 'date',
    ];

    public function witnesses(): HasMany
    {
        return $this->hasMany(NikahWitness::class);
    }
}
