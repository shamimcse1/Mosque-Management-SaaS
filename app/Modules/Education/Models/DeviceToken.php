<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    use BelongsToTenant;

    protected $fillable = ['user_id', 'token', 'platform'];
}
