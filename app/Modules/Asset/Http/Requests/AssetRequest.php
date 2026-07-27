<?php

namespace App\Modules\Asset\Http\Requests;

use App\Modules\Asset\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:assets.manage
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'category'       => ['required', Rule::in(Asset::CATEGORIES)],
            'serial_no'      => ['nullable', 'string', 'max:255'],
            'purchase_date'  => ['nullable', 'date'],
            'purchase_cost'  => ['nullable', 'numeric', 'min:0'],
            'warranty_until' => ['nullable', 'date'],
            'location'       => ['nullable', 'string', 'max:255'],
            'status'         => ['required', Rule::in(Asset::STATUSES)],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ];
    }
}
