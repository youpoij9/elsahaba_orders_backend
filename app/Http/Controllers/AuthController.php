<?php

namespace App\Http\Controllers;

use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/v1/login
     * Authenticate user by phone + password, return Sanctum token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'phone'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['phone' => $credentials['phone'], 'password' => $credentials['password']])) {
            Log::warning('auth.login_failed', [
                'phone' => $credentials['phone'],
                'ip'    => $request->ip(),
                'ua'    => $request->userAgent(),
            ]);

            return $this->error(__('auth.failed'), null, 401);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            Log::warning('auth.login_inactive', [
                'user_id' => $user->id,
                'phone'   => $user->phone,
                'ip'      => $request->ip(),
            ]);

            return $this->error(__('auth.inactive'), null, 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        Log::info('auth.login_success', [
            'user_id' => $user->id,
            'name'    => $user->name,
            'roles'   => $user->getRoleNames()->toArray(),
            'ip'      => $request->ip(),
            'ua'      => $request->userAgent(),
        ]);

        return $this->success([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->getRoleNames(),
            ],
        ], __('auth.login_success'));
    }

    /**
     * POST /api/v1/logout
     * Revoke the current Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        Log::info('auth.logout', [
            'user_id' => $user->id,
            'name'    => $user->name,
            'ip'      => $request->ip(),
        ]);

        $user->currentAccessToken()->delete();

        return $this->success(null, __('auth.logout_success'));
    }

    /**
     * GET /api/v1/me
     * Return the authenticated user with roles.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return $this->success([
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'roles' => $user->getRoleNames(),
        ]);
    }
}
