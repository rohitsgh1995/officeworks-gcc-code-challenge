<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Catalogue\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public product contract. The frontend's src/api/types.ts mirrors this shape;
 * change both together.
 *
 * @property Product $resource
 */
final class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'description' => $this->resource->description,
            'price' => [
                'amount_cents' => $this->resource->priceCents,
                'currency' => $this->resource->currency,
            ],
            'category' => CategoryResource::make($this->resource->category),
            'image_url' => $this->resource->imageUrl,
            'rating' => [
                'average' => $this->resource->ratingAverage,
                'count' => $this->resource->ratingCount,
            ],
        ];
    }
}
