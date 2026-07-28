<?php

namespace App\Modules\Education\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subject extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'code', 'description'];

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(EducationClass::class, 'class_subject')->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'teacher_subject')
            ->withPivot(['education_class_id'])
            ->withTimestamps();
    }
}
