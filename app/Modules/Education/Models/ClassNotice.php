<?php

namespace App\Modules\Education\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassNotice extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'education_class_id', 'teacher_id', 'posted_by', 'title', 'body', 'published_at',
    ];

    protected $casts = ['published_at' => 'datetime'];

    public function educationClass(): BelongsTo
    {
        return $this->belongsTo(EducationClass::class, 'education_class_id');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
