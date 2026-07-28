<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Attendance
 */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'student_id'         => $this->student_id,
            'education_class_id' => $this->education_class_id,
            'section_id'         => $this->section_id,
            'date'               => $this->date,
            'status'             => $this->status,
            'note'               => $this->note,
            'student'            => new StudentResource($this->whenLoaded('student')),
        ];
    }
}
