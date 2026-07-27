<?php

namespace App\Modules\PublicSite\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A message submitted from the public website (contact / ask-the-imam, nikah
 * request, volunteer sign-up, newsletter). Tenant-scoped — each mosque only
 * sees its own submissions in the admin inbox.
 */
class PublicSubmission extends Model
{
    use BelongsToTenant;

    protected $fillable = ['type', 'name', 'email', 'phone', 'message', 'data', 'is_read'];

    protected $casts = [
        'data'    => 'array',
        'is_read' => 'boolean',
    ];

    public const TYPES = [
        'contact'       => 'Contact',
        'nikah_request' => 'Nikah request',
        'volunteer'     => 'Volunteer',
        'newsletter'    => 'Newsletter',
    ];

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
