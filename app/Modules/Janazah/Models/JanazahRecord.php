<?php

namespace App\Modules\Janazah\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class JanazahRecord extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'deceased_name', 'gender', 'age', 'date_of_death', 'janazah_at',
        'burial_location', 'next_of_kin', 'contact_phone', 'status', 'notes',
    ];

    protected $casts = [
        'date_of_death' => 'date',
        'janazah_at'    => 'datetime',
        'age'           => 'integer',
    ];

    public const STATUSES = ['pending', 'scheduled', 'completed'];
    public const GENDERS = ['male', 'female'];
}
