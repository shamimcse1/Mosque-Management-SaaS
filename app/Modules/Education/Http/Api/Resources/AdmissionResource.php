<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Admission
 */
class AdmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'application_no'        => $this->application_no,
            'name'                  => $this->name,
            'date_of_birth'         => optional($this->date_of_birth)->toDateString(),
            'gender'                => $this->gender,
            'phone'                 => $this->phone,
            'email'                 => $this->email,
            'address'               => $this->address,
            'guardian_name'         => $this->guardian_name,
            'guardian_phone'        => $this->guardian_phone,
            'guardian_relationship' => $this->guardian_relationship,
            'desired_class_id'      => $this->education_class_id,
            'previous_education'    => $this->previous_education,
            'status'                => $this->status,
            'review_notes'          => $this->review_notes,
            'reviewed_at'           => optional($this->reviewed_at)->toIso8601String(),
            'student_id'            => $this->student_id,
            'created_at'            => optional($this->created_at)->toIso8601String(),
        ];
    }
}
