<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();
        $subjectId = $this->route('subject')->id ?? null;

        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['nullable', 'string', 'max:40', Rule::unique('subjects', 'code')->where('tenant_id', $tenantId)->ignore($subjectId)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
