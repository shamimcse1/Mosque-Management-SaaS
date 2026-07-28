<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\StudentFee
 */
class StudentFeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $paid = $this->paidAmount();

        return [
            'id'           => $this->id,
            'student_id'   => $this->student_id,
            'category_id'  => $this->fee_category_id,
            'title'        => $this->title,
            'amount'       => (float) $this->amount,
            'paid'         => round($paid, 2),
            'balance'      => round($this->balance(), 2),
            'status'       => $this->status,
            'due_date'     => optional($this->due_date)->toDateString(),
            'period'       => $this->period,
            'notes'        => $this->notes,
            'student'      => new StudentResource($this->whenLoaded('student')),
            'payments'     => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
