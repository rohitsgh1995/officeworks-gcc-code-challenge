<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Catalogue\Contracts\ProductRepository;
use App\Catalogue\TopRatedRanking;
use App\Http\Requests\SearchProductsRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductController extends Controller
{
    public function __construct(private readonly ProductRepository $products) {}

    public function featured(TopRatedRanking $ranking): AnonymousResourceCollection
    {
        return ProductResource::collection($ranking->featured($this->products->all()));
    }

    public function index(SearchProductsRequest $request): AnonymousResourceCollection
    {
        $term = $request->term();

        return ProductResource::collection(
            $term === '' ? $this->products->all() : $this->products->search($term)
        );
    }

    public function show(int $id): ProductResource
    {
        $product = $this->products->find($id) ?? abort(404, 'Product not found.');

        return ProductResource::make($product);
    }
}
