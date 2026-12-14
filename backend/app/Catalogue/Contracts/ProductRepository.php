<?php

declare(strict_types=1);

namespace App\Catalogue\Contracts;

use App\Catalogue\Category;
use App\Catalogue\Exceptions\CatalogueUnavailableException;
use App\Catalogue\Product;

/**
 * The only way the rest of the app reads product data. Swapping the data source means
 * writing a new implementation of this, not touching controllers or the frontend.
 *
 * Every method may throw CatalogueUnavailableException when the source can't be read.
 */
interface ProductRepository
{
    /**
     * @return list<Product>
     *
     * @throws CatalogueUnavailableException
     */
    public function all(): array;

    /** @throws CatalogueUnavailableException */
    public function find(int $id): ?Product;

    /**
     * Products whose text contains every word of the term, case-insensitive.
     *
     * @return list<Product>
     *
     * @throws CatalogueUnavailableException
     */
    public function search(string $term): array;

    /**
     * @return list<Category> sorted by name
     *
     * @throws CatalogueUnavailableException
     */
    public function categories(): array;

    /** @throws CatalogueUnavailableException */
    public function findCategory(string $slug): ?Category;

    /**
     * @return list<Product>
     *
     * @throws CatalogueUnavailableException
     */
    public function inCategory(string $slug): array;
}
