<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVanRequest;
use App\Http\Requests\UpdateVanRequest;
use App\Http\Resources\VanResource;
use App\Http\Traits\ApiResponse;
use App\Models\Van;
use Illuminate\Http\JsonResponse;

class VanController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $vans = Van::withTrashed()->with('users')->orderBy('name')->get();

        return $this->success(VanResource::collection($vans)->response()->getData(true));
    }

    public function store(StoreVanRequest $request): JsonResponse
    {
        $van = Van::create(['name' => $request->name, 'status' => 'active']);
        $van->users()->sync($request->user_ids ?? []);
        $van->load('users');

        return $this->success(new VanResource($van), __('vans.created_successfully'), 201);
    }

    public function update(UpdateVanRequest $request, Van $van): JsonResponse
    {
        $van->update(['name' => $request->name]);
        $van->users()->sync($request->user_ids ?? []);
        $van->load('users');

        return $this->success(new VanResource($van), __('vans.updated_successfully'));
    }

    public function restore(Van $van): JsonResponse
    {
        $van->restore();
        $van->update(['status' => 'active']);

        return $this->success(new VanResource($van), __('vans.updated_successfully'));
    }

    public function destroy(Van $van): JsonResponse
    {
        $van->update(['status' => 'inactive']);
        $van->delete();

        return $this->success(null, __('vans.deleted_successfully'));
    }

    public function forceDelete(Van $van): JsonResponse
    {
        $van->forceDelete();

        return $this->success(null, __('vans.deleted_successfully'));
    }
}
