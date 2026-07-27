<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Models\Income;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:finance.manage
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'income_category_id' => [
                'nullable',
                Rule::exists('income_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'source'      => ['nullable', 'string', 'max:255'],
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'method'      => ['required', Rule::in(Income::METHODS)],
            'reference'   => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date'],
            'note'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}
