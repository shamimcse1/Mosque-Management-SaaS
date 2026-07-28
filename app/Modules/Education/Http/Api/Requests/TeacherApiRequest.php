<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'qualification'  => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:40'],
            'email'          => ['nullable', 'email', 'max:255'],
            'bio'            => ['nullable', 'string', 'max:2000'],
            'status'         => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
