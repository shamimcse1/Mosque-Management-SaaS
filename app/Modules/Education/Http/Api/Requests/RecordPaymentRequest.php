<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount'    => ['required', 'numeric', 'min:0.01'],
            'method'    => ['nullable', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'paid_at'   => ['nullable', 'date'],
        ];
    }
}
