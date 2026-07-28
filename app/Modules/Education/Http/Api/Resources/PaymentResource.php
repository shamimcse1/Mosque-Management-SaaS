<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'student_fee_id' => $this->student_fee_id,
            'receipt_no'     => $this->receipt_no,
            'amount'         => (float) $this->amount,
            'method'         => $this->method,
            'reference'      => $this->reference,
            'paid_at'        => optional($this->paid_at)->toDateString(),
        ];
    }
}
