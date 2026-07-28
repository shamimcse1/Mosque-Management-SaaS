<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'relationship' => ['nullable', Rule::in(['father', 'mother', 'guardian', 'other'])],
            'phone'        => ['nullable', 'string', 'max:40'],
            'email'        => ['nullable', 'email', 'max:255'],
            'address'      => ['nullable', 'string', 'max:1000'],
            'occupation'   => ['nullable', 'string', 'max:255'],
        ];
    }
}
