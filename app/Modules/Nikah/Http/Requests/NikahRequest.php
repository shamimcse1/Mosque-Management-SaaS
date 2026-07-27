<?php

namespace App\Modules\Nikah\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NikahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:nikah.manage
    }

    public function rules(): array
    {
        return [
            'groom_name'   => ['required', 'string', 'max:255'],
            'groom_father' => ['nullable', 'string', 'max:255'],
            'bride_name'   => ['required', 'string', 'max:255'],
            'bride_father' => ['nullable', 'string', 'max:255'],
            'mahr'         => ['nullable', 'numeric', 'min:0'],
            'registrar'    => ['nullable', 'string', 'max:255'],
            'location'     => ['nullable', 'string', 'max:255'],
            'nikah_date'   => ['required', 'date'],
            'status'       => ['required', Rule::in(['booked', 'registered'])],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}
