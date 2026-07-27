<?php

namespace App\Modules\Announcement\Http\Requests;

use App\Modules\Announcement\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:announcements.manage
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body'  => ['required', 'string', 'max:5000'],
            'type'  => ['required', Rule::in(Announcement::TYPES)],
        ];
    }
}
