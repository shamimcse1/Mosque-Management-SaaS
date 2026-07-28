<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();
        $classId = $this->route('class')->id ?? null;

        return [
            'student_id' => ['required', Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('tenant_id', $tenantId)->where('education_class_id', $classId)],
            'roll_no'    => ['nullable', 'string', 'max:40'],
            'session'    => ['nullable', 'string', 'max:20'],
        ];
    }
}
