<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'name'          => ['required', 'string', 'max:255'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'capacity'      => ['nullable', 'integer', 'min:1', 'max:100000'],
            'teacher_id'    => ['nullable', Rule::exists('teachers', 'id')->where('tenant_id', $tenantId)],
            'schedule'      => ['nullable', 'string', 'max:255'],
            'monthly_fee'   => ['nullable', 'numeric', 'min:0'],
            'status'        => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
