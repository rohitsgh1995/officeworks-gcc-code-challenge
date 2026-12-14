<?php

declare(strict_types=1);

namespace App\Providers;

use App\Catalogue\Contracts\ProductRepository;
use App\Catalogue\FakeStore\FakeStoreProductMapper;
use App\Catalogue\FakeStore\FakeStoreProductRepository;
use App\Catalogue\TopRatedRanking;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped, not singleton: the repository memoises the product list, which must not
        // outlive a request if this ever runs under Octane or a queue worker.
        $this->app->scoped(ProductRepository::class, function (Application $app): ProductRepository {
            $config = $app->make(Config::class);

            return match ($driver = $config->get('catalogue.driver')) {
                'fakestore' => new FakeStoreProductRepository(
                    http: $app->make(Http::class),
                    cache: $app->make('cache.store'),
                    logger: $app->make('log'),
                    mapper: new FakeStoreProductMapper($config->get('catalogue.currency')),
                    baseUrl: $config->get('catalogue.fakestore.base_url'),
                    timeoutSeconds: $config->get('catalogue.fakestore.timeout'),
                    cacheTtlSeconds: $config->get('catalogue.cache_ttl'),
                ),
                default => throw new InvalidArgumentException("Unknown catalogue driver [{$driver}]."),
            };
        });

        $this->app->singleton(TopRatedRanking::class, function (Application $app): TopRatedRanking {
            $config = $app->make(Config::class);

            return new TopRatedRanking(
                curatedIds: $config->get('catalogue.featured_ids'),
                featuredLimit: $config->get('catalogue.featured_limit'),
                categoryTopRatedLimit: $config->get('catalogue.category_top_rated_limit'),
            );
        });
    }
}
