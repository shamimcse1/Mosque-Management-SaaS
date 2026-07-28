<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\FeeCategory
 */
class FeeCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'description'    => $this->description,
            'default_amount' => $this->default_amount,
            'frequency'      => $this->frequency,
            'is_active'      => $this->is_active,
        ];
    }
}
