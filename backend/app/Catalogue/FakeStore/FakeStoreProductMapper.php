<?php

declare(strict_types=1);

namespace App\Catalogue\FakeStore;

use App\Catalogue\Category;
use App\Catalogue\Product;
use Illuminate\Support\Str;

/**
 * Translates Fake Store's payload into our Product. This is the only place that knows
 * Fake Store field names; when the data source changes, this file goes with it.
 */
final readonly class FakeStoreProductMapper
{
    public function __construct(private string $currency) {}

    /**
     * Returns null for items missing the fields we can't render a product without.
     *
     * @param  array<mixed>  $item
     */
    public function map(array $item): ?Product
    {
        $id = $item['id'] ?? null;
        $title = $item['title'] ?? null;
        $price = $item['price'] ?? null;
        $category = $item['category'] ?? null;

        if (! is_int($id) || $id < 1
            || ! is_string($title) || trim($title) === ''
            || ! is_numeric($price) || $price < 0
            || ! is_string($category) || trim($category) === '') {
            return null;
        }

        $rating = is_array($item['rating'] ?? null) ? $item['rating'] : [];
        $description = $item['description'] ?? null;
        $image = $item['image'] ?? null;

        return new Product(
            id: $id,
            title: trim($title),
            description: is_string($description) ? trim($description) : '',
            // Prices arrive as floats (e.g. 109.95); keep money as integer cents from here on.
            priceCents: (int) round((float) $price * 100),
            currency: $this->currency,
            category: Category::fromName(Str::ucfirst(trim($category))),
            imageUrl: is_string($image) && $image !== '' ? $image : null,
            ratingAverage: is_numeric($rating['rate'] ?? null) ? (float) $rating['rate'] : 0.0,
            ratingCount: is_numeric($rating['count'] ?? null) ? (int) $rating['count'] : 0,
        );
    }
}
