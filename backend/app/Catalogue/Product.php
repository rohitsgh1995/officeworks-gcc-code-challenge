<?php

declare(strict_types=1);

namespace App\Catalogue;

final readonly class Product
{
    public function __construct(
        public int $id,
        public string $title,
        public string $description,
        public int $priceCents,
        public string $currency,
        public Category $category,
        public ?string $imageUrl,
        public float $ratingAverage,
        public int $ratingCount,
    ) {}
}
