<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake(); // HTTP client retry backoff shouldn't slow the suite down
    }

    /**
     * Fake Store's real /products payload (20 products, 4 categories), captured once.
     *
     * @return list<array<string, mixed>>
     */
    protected function fakeStoreProducts(): array
    {
        return json_decode(
            file_get_contents(__DIR__.'/Fixtures/fakestore-products.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    protected function fakeStoreResponds(mixed $body = null, int $status = 200): void
    {
        Http::fake([
            'fakestore.test/products' => Http::response($body ?? $this->fakeStoreProducts(), $status),
        ]);
    }
}
