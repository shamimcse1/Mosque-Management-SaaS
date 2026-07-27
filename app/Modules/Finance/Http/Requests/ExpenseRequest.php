<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:finance.manage
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'expense_category_id' => [
                'nullable',
                Rule::exists('expense_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'payee'     => ['nullable', 'string', 'max:255'],
            'amount'    => ['required', 'numeric', 'min:0.01'],
            'method'    => ['required', Rule::in(Expense::METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'spent_at'  => ['required', 'date'],
            'note'      => ['nullable', 'string', 'max:1000'],
        ];
    }
}
