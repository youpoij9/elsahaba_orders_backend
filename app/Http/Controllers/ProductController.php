<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Product::withTrashed();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage  = min((int) $request->input('per_page', 20), 1000);
        $products = $query->orderBy('name')->paginate($perPage);

        return $this->success(ProductResource::collection($products)->response()->getData(true));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return $this->success(new ProductResource($product), __('products.created_successfully'), 201);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        return $this->success(new ProductResource($product), __('products.updated_successfully'));
    }

    public function restore(Product $product): JsonResponse
    {
        $product->restore();
        $product->update(['is_active' => true]);

        return $this->success(new ProductResource($product), __('products.updated_successfully'));
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->update(['is_active' => false]);
        $product->delete();

        return $this->success(null, __('products.deleted_successfully'));
    }

    public function forceDelete(Product $product): JsonResponse
    {
        $product->forceDelete();

        return $this->success(null, __('products.deleted_successfully'));
    }
}
