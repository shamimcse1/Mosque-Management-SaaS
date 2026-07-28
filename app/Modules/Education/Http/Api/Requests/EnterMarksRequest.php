<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnterMarksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'entries'                  => ['required', 'array', 'min:1'],
            'entries.*.student_id'     => ['required', Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'entries.*.marks_obtained' => ['required', 'numeric', 'min:0'],
        ];
    }
}
