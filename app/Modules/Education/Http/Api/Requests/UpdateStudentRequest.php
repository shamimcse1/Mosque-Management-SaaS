<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();
        $studentId = $this->route('student')->id ?? null;

        return [
            'name'               => ['sometimes', 'required', 'string', 'max:255'],
            'registration_no'    => ['nullable', 'string', 'max:100', Rule::unique('students', 'registration_no')->where('tenant_id', $tenantId)->ignore($studentId)],
            'education_class_id'  => ['nullable', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
            'guardian_name'      => ['nullable', 'string', 'max:255'],
            'phone'              => ['nullable', 'string', 'max:40'],
            'email'              => ['nullable', 'email', 'max:255'],
            'date_of_birth'      => ['nullable', 'date'],
            'gender'             => ['nullable', Rule::in(['male', 'female', 'other'])],
            'blood_group'        => ['nullable', 'string', 'max:8'],
            'nationality'        => ['nullable', 'string', 'max:100'],
            'address'            => ['nullable', 'string', 'max:1000'],
            'medical_info'       => ['nullable', 'string', 'max:2000'],
            'previous_education' => ['nullable', 'string', 'max:2000'],
            'admission_date'     => ['nullable', 'date'],
            'session'            => ['nullable', 'string', 'max:20'],
            'photo'              => ['nullable', 'string', 'max:2048'],
            'status'             => ['sometimes', 'required', Rule::in(Student::STATUSES)],
        ];
    }
}
