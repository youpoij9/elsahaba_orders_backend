<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = User::with('roles');

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        $users = $query->orderBy('name')->paginate(20);

        return $this->success(UserResource::collection($users)->response()->getData(true));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'phone'    => $request->phone,
            'password' => Hash::make($request->password),
            'is_active'=> true,
        ]);

        $user->assignRole($request->role);
        $user->load('roles');

        return $this->success(new UserResource($user), __('users.created_successfully'), 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user->update([
            'name'  => $request->name,
            'phone' => $request->phone,
        ]);

        $user->syncRoles([$request->role]);
        $user->load('roles');

        return $this->success(new UserResource($user), __('users.updated_successfully'));
    }

    public function activate(User $user): JsonResponse
    {
        $user->update(['is_active' => true]);

        return $this->success(null, __('users.updated_successfully'));
    }

    public function deactivate(User $user): JsonResponse
    {
        $user->tokens()->delete();
        $user->update(['is_active' => false]);

        return $this->success(null, __('users.deactivated_successfully'));
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return $this->success(null, __('users.deleted_successfully'));
    }
}
