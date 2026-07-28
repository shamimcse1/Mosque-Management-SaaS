<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkAttendanceRequest extends FormRequest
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
            'date'                 => ['required', 'date'],
            'section_id'           => ['nullable', Rule::exists('sections', 'id')->where('tenant_id', $tenantId)->where('education_class_id', $classId)],
            'entries'              => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'entries.*.status'     => ['required', Rule::in(Attendance::STATUSES)],
            'entries.*.note'       => ['nullable', 'string', 'max:255'],
        ];
    }
}
