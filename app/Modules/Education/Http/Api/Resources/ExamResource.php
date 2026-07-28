<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Exam
 */
class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'session'            => $this->session,
            'education_class_id' => $this->education_class_id,
            'held_on'            => optional($this->held_on)->toDateString(),
            'starts_on'          => optional($this->starts_on)->toDateString(),
            'ends_on'            => optional($this->ends_on)->toDateString(),
            'total_marks'        => $this->total_marks,
            'status'             => $this->status,
            'subjects'           => $this->whenLoaded('subjects', fn () => $this->subjects->map(fn ($s) => [
                'id'          => $s->id,
                'name'        => $s->name,
                'code'        => $s->code,
                'exam_date'   => $s->pivot->exam_date, // stored as Y-m-d
                'total_marks' => (int) $s->pivot->total_marks,
                'pass_marks'  => $s->pivot->pass_marks !== null ? (int) $s->pivot->pass_marks : null,
            ])),
        ];
    }
}
