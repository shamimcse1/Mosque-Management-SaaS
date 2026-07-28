<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignExamSubjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'subjects'               => ['required', 'array', 'min:1'],
            'subjects.*.subject_id'  => ['required', Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
            'subjects.*.exam_date'   => ['nullable', 'date'],
            'subjects.*.total_marks' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'subjects.*.pass_marks'  => ['nullable', 'integer', 'min:0'],
        ];
    }
}
