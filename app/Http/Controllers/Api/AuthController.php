<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Token authentication for the mobile API (Laravel Sanctum). Emails are
 * globally unique, so login needs no tenant hint — the user's tenant is derived
 * from their record and primed for role resolution.
 */
class AuthController extends ApiController
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email'))->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            return $this->respondError('These credentials do not match our records.', null, 401);
        }

        // Block login into a suspended workspace (platform admins are exempt).
        if ($user->tenant_id !== null) {
            $tenant = Tenant::find($user->tenant_id);
            if ($tenant && $tenant->status === Tenant::STATUS_SUSPENDED) {
                return $this->respondError('This workspace is suspended.', null, 403);
            }
            // Scope spatie roles to the user's tenant so role names resolve.
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
        }

        $device = $request->string('device_name')->toString() ?: 'mobile';
        $token = $user->createToken($device)->plainTextToken;

        return $this->respondOk([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => new UserResource($user),
        ], 'Logged in.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->respondOk(new UserResource($request->user()), 'OK');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->respondNoContent('Logged out.');
    }
}
