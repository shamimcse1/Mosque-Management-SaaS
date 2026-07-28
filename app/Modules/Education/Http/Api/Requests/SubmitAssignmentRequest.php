<?php

namespace App\Modules\Education\Http\Api\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content'    => ['required_without:attachment', 'nullable', 'string', 'max:10000'],
            'attachment' => ['required_without:content', 'nullable', 'file', 'max:10240'],
        ];
    }
}
