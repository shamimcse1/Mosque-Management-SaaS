<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Assignment
 */
class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'title'              => $this->title,
            'description'        => $this->description,
            'education_class_id' => $this->education_class_id,
            'section_id'         => $this->section_id,
            'subject_id'         => $this->subject_id,
            'teacher_id'         => $this->teacher_id,
            'attachment_url'     => $this->attachment_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment_path) : null,
            'total_marks'        => $this->total_marks,
            'due_at'             => optional($this->due_at)->toIso8601String(),
            'status'             => $this->status,
            'submissions_count'  => $this->whenCounted('submissions'),
            'subject'            => new SubjectResource($this->whenLoaded('subject')),
            'submissions'        => SubmissionResource::collection($this->whenLoaded('submissions')),
        ];
    }
}
