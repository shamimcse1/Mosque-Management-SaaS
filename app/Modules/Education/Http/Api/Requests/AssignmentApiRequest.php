<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Assignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignmentApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'education_class_id' => [$required, Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
            'section_id'         => ['nullable', Rule::exists('sections', 'id')->where('tenant_id', $tenantId)],
            'subject_id'         => ['nullable', Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
            'teacher_id'         => ['nullable', Rule::exists('teachers', 'id')->where('tenant_id', $tenantId)],
            'title'              => [$required, 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'total_marks'        => ['nullable', 'integer', 'min:1', 'max:10000'],
            'due_at'             => ['nullable', 'date'],
            'status'             => ['nullable', Rule::in([Assignment::STATUS_DRAFT, Assignment::STATUS_PUBLISHED])],
            'attachment'         => ['nullable', 'file', 'max:10240'],
        ];
    }
}
