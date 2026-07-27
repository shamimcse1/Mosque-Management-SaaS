<?php

namespace App\Modules\Donation\Http\Requests;

use App\Modules\Donation\Models\Donation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by can:donations.manage on the route
    }

    public function rules(): array
    {
        $tenantId = app('tenant.context')->id();

        return [
            'donation_category_id' => [
                'nullable',
                Rule::exists('donation_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'member_id' => [
                'nullable',
                Rule::exists('members', 'id')->where('tenant_id', $tenantId),
            ],
            'donor_name'  => ['nullable', 'string', 'max:255'],
            'donor_phone' => ['nullable', 'string', 'max:40'],
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'method'      => ['required', Rule::in(Donation::methods())],
            'reference'   => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date'],
            'note'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}
