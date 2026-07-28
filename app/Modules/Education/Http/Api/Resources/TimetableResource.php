<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Timetable
 */
class TimetableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'education_class_id' => $this->education_class_id,
            'section_id'         => $this->section_id,
            'day'                => $this->day,
            'start_time'         => substr((string) $this->start_time, 0, 5),
            'end_time'           => substr((string) $this->end_time, 0, 5),
            'room'               => $this->room,
            'subject'            => new SubjectResource($this->whenLoaded('subject')),
            'teacher'            => new TeacherResource($this->whenLoaded('teacher')),
            'class'              => new ClassResource($this->whenLoaded('educationClass')),
        ];
    }
}
