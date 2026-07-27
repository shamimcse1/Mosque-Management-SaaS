<?php

namespace App\Modules\Education\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'teacher_id'  => ['nullable', Rule::exists('teachers', 'id')->where('tenant_id', app('tenant.context')->id())],
            'schedule'    => ['nullable', 'string', 'max:255'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'status'      => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
