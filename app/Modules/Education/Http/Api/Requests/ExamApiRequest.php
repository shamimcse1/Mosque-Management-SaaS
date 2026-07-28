<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Exam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamApiRequest extends FormRequest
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
            'name'               => ['required', 'string', 'max:255'],
            'session'            => ['nullable', 'string', 'max:20'],
            'held_on'            => ['nullable', 'date'],
            'starts_on'          => ['nullable', 'date'],
            'ends_on'            => ['nullable', 'date', 'after_or_equal:starts_on'],
            'total_marks'        => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status'             => ['nullable', Rule::in([Exam::STATUS_DRAFT, Exam::STATUS_SCHEDULED, Exam::STATUS_PUBLISHED])],
        ];
    }
}
