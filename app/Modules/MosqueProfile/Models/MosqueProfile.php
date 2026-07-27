<?php

namespace App\Modules\MosqueProfile\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Public-facing profile for a mosque (one per tenant). Powers the public
 * website and appears on receipts/reports headers.
 */
class MosqueProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = ['about', 'address', 'phone', 'email', 'website', 'bank_info', 'livestream_url', 'socials'];

    protected $casts = ['socials' => 'array'];
}
