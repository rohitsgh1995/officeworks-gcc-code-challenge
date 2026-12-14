<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Catalogue\Contracts\ProductRepository;
use App\Catalogue\TopRatedRanking;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CategoryController extends Controller
{
    public function __construct(private readonly ProductRepository $products) {}

    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->products->categories());
    }

    public function show(string $slug, TopRatedRanking $ranking): JsonResponse
    {
        $category = $this->products->findCategory($slug) ?? abort(404, 'Category not found.');

        $split = $ranking->splitForCategory($this->products->inCategory($category->slug));

        return response()->json([
            'data' => [
                'category' => CategoryResource::make($category),
                'top_rated' => ProductResource::collection($split['top_rated']),
                'more' => ProductResource::collection($split['more']),
            ],
        ]);
    }
}
