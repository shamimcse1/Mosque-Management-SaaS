<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Assign one fee to every active student in a class. */
class BulkAssignFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'education_class_id' => ['required', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
            'fee_category_id'    => ['nullable', Rule::exists('fee_categories', 'id')->where('tenant_id', $tenantId)],
            'title'              => ['required', 'string', 'max:255'],
            'amount'             => ['required', 'numeric', 'min:0'],
            'due_date'           => ['nullable', 'date'],
            'period'             => ['nullable', 'string', 'max:20'],
        ];
    }
}
