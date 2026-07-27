<?php

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:events.manage
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'type'        => ['required', Rule::in(Event::TYPES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'location'    => ['nullable', 'string', 'max:255'],
            'starts_at'   => ['required', 'date'],
            'ends_at'     => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity'    => ['nullable', 'integer', 'min:1'],
            'status'      => ['required', Rule::in(Event::STATUSES)],
        ];
    }
}
