<?php

namespace App\Modules\Education\Http\Requests;

use App\Modules\Education\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'               => ['required', 'string', 'max:255'],
            'guardian_name'      => ['nullable', 'string', 'max:255'],
            'phone'              => ['nullable', 'string', 'max:40'],
            'date_of_birth'      => ['nullable', 'date'],
            'education_class_id' => ['nullable', Rule::exists('education_classes', 'id')->where('tenant_id', app('tenant.context')->id())],
            'status'             => ['required', Rule::in(Student::STATUSES)],
        ];
    }
}
