<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Guardian
 */
class GuardianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'relationship' => $this->relationship,
            'phone'        => $this->phone,
            'email'        => $this->email,
            'address'      => $this->address,
            'occupation'   => $this->occupation,
            'user_id'      => $this->user_id,
            // Pivot data when loaded through a student.
            'is_primary'   => $this->whenPivotLoaded('guardian_student', fn () => (bool) $this->pivot->is_primary),
            'pivot_relationship' => $this->whenPivotLoaded('guardian_student', fn () => $this->pivot->relationship),
        ];
    }
}
