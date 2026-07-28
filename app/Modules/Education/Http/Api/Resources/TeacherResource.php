<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Teacher
 */
class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'specialization' => $this->specialization,
            'qualification'  => $this->qualification,
            'phone'          => $this->phone,
            'email'          => $this->email,
            'photo'          => $this->photo,
            'bio'            => $this->when($request->routeIs('*.show'), $this->bio),
            'status'         => $this->status,
            'classes'        => ClassResource::collection($this->whenLoaded('classes')),
            'subjects'       => SubjectResource::collection($this->whenLoaded('subjects')),
        ];
    }
}
