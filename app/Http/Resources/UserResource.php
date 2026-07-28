<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'email'     => $this->email,
            'tenant_id' => $this->tenant_id,
            'roles'     => $this->getRoleNames(),
            'is_platform_admin' => (bool) $this->is_platform_admin,
        ];
    }
}
