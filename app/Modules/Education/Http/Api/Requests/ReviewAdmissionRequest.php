<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared payload for approve / reject / enroll actions. `education_class_id`
 * lets an admin place the applicant into a class at enrollment time.
 */
class ReviewAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'review_notes'      => ['nullable', 'string', 'max:2000'],
            'education_class_id' => ['nullable', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
        ];
    }
}
