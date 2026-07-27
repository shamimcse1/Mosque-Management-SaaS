<?php

namespace App\Modules\Staff\Http\Requests;

use App\Modules\Staff\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:staff.manage
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'designation'    => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:40'],
            'email'          => ['nullable', 'email', 'max:255'],
            'monthly_salary' => ['nullable', 'numeric', 'min:0'],
            'joined_at'      => ['nullable', 'date'],
            'status'         => ['required', Rule::in(Staff::statuses())],
            'performance_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
