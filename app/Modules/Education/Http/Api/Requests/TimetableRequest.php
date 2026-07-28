<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Timetable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimetableRequest extends FormRequest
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
            'section_id'         => ['nullable', Rule::exists('sections', 'id')->where('tenant_id', $tenantId)],
            'subject_id'         => ['nullable', Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
            'teacher_id'         => ['nullable', Rule::exists('teachers', 'id')->where('tenant_id', $tenantId)],
            'day'                => ['required', Rule::in(Timetable::DAYS)],
            'start_time'         => ['required', 'date_format:H:i'],
            'end_time'           => ['required', 'date_format:H:i', 'after:start_time'],
            'room'               => ['nullable', 'string', 'max:100'],
        ];
    }
}
