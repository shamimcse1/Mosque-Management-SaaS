<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\AssignmentSubmission
 */
class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'assignment_id'  => $this->assignment_id,
            'student_id'     => $this->student_id,
            'content'        => $this->content,
            'attachment_url' => $this->attachment_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment_path) : null,
            'submitted_at'   => optional($this->submitted_at)->toIso8601String(),
            'status'         => $this->status,
            'marks'          => $this->marks,
            'feedback'       => $this->feedback,
            'student'        => new StudentResource($this->whenLoaded('student')),
        ];
    }
}
