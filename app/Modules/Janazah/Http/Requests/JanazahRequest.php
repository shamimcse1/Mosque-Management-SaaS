<?php

namespace App\Modules\Janazah\Http\Requests;

use App\Modules\Janazah\Models\JanazahRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JanazahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:janazah.manage
    }

    public function rules(): array
    {
        return [
            'deceased_name'   => ['required', 'string', 'max:255'],
            'gender'          => ['nullable', Rule::in(JanazahRecord::GENDERS)],
            'age'             => ['nullable', 'integer', 'min:0', 'max:150'],
            'date_of_death'   => ['required', 'date'],
            'janazah_at'      => ['nullable', 'date'],
            'burial_location' => ['nullable', 'string', 'max:255'],
            'next_of_kin'     => ['nullable', 'string', 'max:255'],
            'contact_phone'   => ['nullable', 'string', 'max:40'],
            'status'          => ['required', Rule::in(JanazahRecord::STATUSES)],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }
}
