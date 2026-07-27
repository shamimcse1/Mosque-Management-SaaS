<?php

namespace App\Modules\Education\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:education.manage
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:40'],
            'email'          => ['nullable', 'email', 'max:255'],
            'status'         => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
