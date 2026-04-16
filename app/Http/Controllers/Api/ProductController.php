<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    private const PRODUCTS_CACHE_VERSION_KEY = 'products:cache:version';

    public function index(): AnonymousResourceCollection
    {
        $cache = $this->productCacheStore();
        $cacheKey = sprintf(
            'products:index:v%s:name=%s:min=%s:max=%s:page=%s',
            $this->currentCacheVersion(),
            request('name', ''),
            request('min_price', ''),
            request('max_price', ''),
            request('page', 1)
        );

        $products = $cache->remember($cacheKey, now()->addMinutes(10), function () {
            $query = Product::query();

            if ($name = request('name')) {
                $query->where('name', 'like', '%' . $name . '%');
            }

            if ($minPrice = request('min_price')) {
                $query->where('price', '>=', $minPrice);
            }

            if ($maxPrice = request('max_price')) {
                $query->where('price', '<=', $maxPrice);
            }

            return $query->latest()->paginate(10);
        });

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());
        $this->invalidateProductsCache();

        return response()->json([
            'message' => 'Product created successfully.',
            'data' => new ProductResource($product),
        ], 201);
    }

    public function show(Product $product): ProductResource
    {
        $cache = $this->productCacheStore();
        $cacheKey = sprintf(
            'products:show:v%s:id=%s',
            $this->currentCacheVersion(),
            $product->id
        );

        $cachedProduct = $cache->remember(
            $cacheKey,
            now()->addMinutes(10),
            fn () => Product::query()->findOrFail($product->id)
        );

        return new ProductResource($cachedProduct);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());
        $this->invalidateProductsCache();

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => new ProductResource($product->refresh()),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();
        $this->invalidateProductsCache();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    private function currentCacheVersion(): int
    {
        return (int) $this->productCacheStore()->get(self::PRODUCTS_CACHE_VERSION_KEY, 1);
    }

    private function invalidateProductsCache(): void
    {
        $this->productCacheStore()->increment(self::PRODUCTS_CACHE_VERSION_KEY);
    }

    private function productCacheStore(): CacheRepository
    {
        return config('cache.default') === 'redis'
            ? Cache::store('redis')
            : Cache::store(config('cache.default'));
    }
}
