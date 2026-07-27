<?php

namespace App\Modules\Member\Http\Requests;

use App\Modules\Member\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (can:members.manage) already gates this; allow here.
        return true;
    }

    public function rules(): array
    {
        $memberId = $this->route('member')?->id;

        return [
            'name'          => ['required', 'string', 'max:255'],
            'phone'         => ['nullable', 'string', 'max:40'],
            'email'         => ['nullable', 'email', 'max:255'],
            'membership_no' => [
                'nullable', 'string', 'max:50',
                // Unique within the tenant. TenantScope on the model keeps this
                // check scoped, but we assert the tenant_id explicitly for safety.
                Rule::unique('members', 'membership_no')
                    ->where('tenant_id', app('tenant.context')->id())
                    ->ignore($memberId),
            ],
            'address'       => ['nullable', 'string', 'max:1000'],
            'status'        => ['required', Rule::in(Member::statuses())],
            'joined_at'     => ['nullable', 'date'],
            'family_id'     => ['nullable', Rule::exists('families', 'id')->where('tenant_id', app('tenant.context')->id())],
            'is_volunteer'  => ['sometimes', 'boolean'],
            'volunteer_role' => ['nullable', 'string', 'max:255'],
        ];
    }
}
