<?php

declare(strict_types=1);

namespace App\Catalogue\FakeStore;

use App\Catalogue\Category;
use App\Catalogue\Contracts\ProductRepository;
use App\Catalogue\Exceptions\CatalogueUnavailableException;
use App\Catalogue\Product;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Fake Store has 20 products and no search or filtering worth using, so we fetch the
 * full list once, cache the raw payload, and answer every query from memory.
 *
 * Lookups by id deliberately go through the list rather than GET /products/{id}: that
 * endpoint answers 200 with an empty body for ids that don't exist.
 */
final class FakeStoreProductRepository implements ProductRepository
{
    public const CACHE_KEY = 'catalogue.fakestore.products';

    /** @var list<Product>|null */
    private ?array $products = null;

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly LoggerInterface $logger,
        private readonly FakeStoreProductMapper $mapper,
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds,
        private readonly int $cacheTtlSeconds,
    ) {}

    public function all(): array
    {
        return $this->products ??= $this->mapAll($this->fetch());
    }

    public function find(int $id): ?Product
    {
        foreach ($this->all() as $product) {
            if ($product->id === $id) {
                return $product;
            }
        }

        return null;
    }

    public function search(string $term): array
    {
        $words = preg_split('/\s+/u', Str::lower(trim($term)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return $this->all();
        }

        return array_values(array_filter($this->all(), function (Product $product) use ($words): bool {
            $text = Str::lower(implode(' ', [$product->title, $product->description, $product->category->name]));

            foreach ($words as $word) {
                if (! str_contains($text, $word)) {
                    return false;
                }
            }

            return true;
        }));
    }

    public function categories(): array
    {
        $categories = [];

        foreach ($this->all() as $product) {
            $categories[$product->category->slug] = $product->category;
        }

        usort($categories, fn (Category $a, Category $b): int => strcmp($a->name, $b->name));

        return $categories;
    }

    public function findCategory(string $slug): ?Category
    {
        foreach ($this->categories() as $category) {
            if ($category->slug === $slug) {
                return $category;
            }
        }

        return null;
    }

    public function inCategory(string $slug): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (Product $product): bool => $product->category->slug === $slug,
        ));
    }

    /**
     * The raw payload is cached rather than mapped Products, so a deploy that changes the
     * Product class never has to unserialize objects written by the previous version.
     * Failures throw out of remember() and are therefore never cached.
     *
     * @return list<mixed>
     */
    private function fetch(): array
    {
        return $this->cache->remember(self::CACHE_KEY, $this->cacheTtlSeconds, function (): array {
            try {
                $response = $this->http
                    ->baseUrl($this->baseUrl)
                    ->acceptJson()
                    ->timeout($this->timeoutSeconds)
                    ->retry(2, 200, throw: false)
                    ->get('/products');
            } catch (ConnectionException $e) {
                throw new CatalogueUnavailableException('Could not connect to Fake Store.', previous: $e);
            }

            $payload = $response->json();

            if (! $response->successful() || ! is_array($payload) || ! array_is_list($payload)) {
                throw new CatalogueUnavailableException(
                    "Fake Store returned an unusable response (HTTP {$response->status()})."
                );
            }

            return $payload;
        });
    }

    /**
     * @param  list<mixed>  $items
     * @return list<Product>
     */
    private function mapAll(array $items): array
    {
        $products = [];

        foreach ($items as $item) {
            $product = is_array($item) ? $this->mapper->map($item) : null;

            if ($product !== null) {
                $products[] = $product;
            }
        }

        if (count($products) !== count($items)) {
            $this->logger->warning('Skipped malformed Fake Store products', [
                'received' => count($items),
                'mapped' => count($products),
            ]);
        }

        return $products;
    }
}
