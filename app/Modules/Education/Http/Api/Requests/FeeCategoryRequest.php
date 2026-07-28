<?php

namespace App\Modules\Education\Http\Api\Requests;

use App\Modules\Education\Models\FeeCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'frequency'      => ['nullable', Rule::in(FeeCategory::FREQUENCIES)],
            'is_active'      => ['boolean'],
        ];
    }
}
