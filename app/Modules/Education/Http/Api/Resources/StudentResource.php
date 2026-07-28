<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Student
 */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'registration_no'   => $this->registration_no,
            'name'              => $this->name,
            'photo'             => $this->photo,
            'date_of_birth'     => optional($this->date_of_birth)->toDateString(),
            'gender'            => $this->gender,
            'blood_group'       => $this->blood_group,
            'phone'             => $this->phone,
            'email'             => $this->email,
            'address'           => $this->address,
            'nationality'       => $this->nationality,
            'status'            => $this->status,
            'session'           => $this->session,
            'admission_date'    => optional($this->admission_date)->toDateString(),
            'class'             => [
                'id'   => $this->education_class_id,
                'name' => $this->whenLoaded('educationClass', fn () => $this->educationClass?->name),
            ],
            // Detail-only relations (loaded on show).
            'guardian_name'      => $this->guardian_name,
            'medical_info'       => $this->when($request->routeIs('*.show'), $this->medical_info),
            'previous_education' => $this->when($request->routeIs('*.show'), $this->previous_education),
            'guardians'          => GuardianResource::collection($this->whenLoaded('guardians')),
            'documents'          => StudentDocumentResource::collection($this->whenLoaded('documents')),
            'created_at'         => optional($this->created_at)->toIso8601String(),
        ];
    }
}
