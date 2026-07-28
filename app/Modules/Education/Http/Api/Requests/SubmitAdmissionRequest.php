<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admission application intake. Usable both by an authenticated admin and by a
 * prospective applicant (public, with an X-Tenant header). Only applicant data
 * is accepted — status/review fields are set by the workflow, never the client.
 */
class SubmitAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'name'                  => ['required', 'string', 'max:255'],
            'date_of_birth'         => ['nullable', 'date'],
            'gender'                => ['nullable', Rule::in(['male', 'female', 'other'])],
            'phone'                 => ['nullable', 'string', 'max:40'],
            'email'                 => ['nullable', 'email', 'max:255'],
            'address'               => ['nullable', 'string', 'max:1000'],
            'guardian_name'         => ['required', 'string', 'max:255'],
            'guardian_phone'        => ['required', 'string', 'max:40'],
            'guardian_relationship' => ['nullable', 'string', 'max:40'],
            'education_class_id'     => ['nullable', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
            'previous_education'    => ['nullable', 'string', 'max:2000'],
        ];
    }
}
