<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FeaturedProductsTest extends TestCase
{
    #[Test]
    public function home_page_shows_the_five_products_the_owner_chose_in_their_order(): void
    {
        config(['catalogue.featured_ids' => [17, 1, 11, 5, 3]]);
        $this->fakeStoreResponds();

        $response = $this->getJson('/api/products/featured');

        $response->assertOk();
        $this->assertSame([17, 1, 11, 5, 3], $response->json('data.*.id'));
    }

    #[Test]
    public function products_are_returned_in_the_public_contract_shape(): void
    {
        config(['catalogue.featured_ids' => [1]]);
        $this->fakeStoreResponds();

        $this->getJson('/api/products/featured')
            ->assertOk()
            ->assertJsonPath('data.0', [
                'id' => 1,
                'title' => 'Fjallraven - Foldsack No. 1 Backpack, Fits 15 Laptops',
                'description' => 'Your perfect pack for everyday use and walks in the forest. Stash your laptop (up to 15 inches) in the padded sleeve, your everyday',
                'price' => ['amount_cents' => 10995, 'currency' => 'AUD'],
                'category' => ['slug' => 'mens-clothing', 'name' => "Men's clothing"],
                'image_url' => 'https://fakestoreapi.com/img/81fPKd-2AYL._AC_SL1500_t.png',
                'rating' => ['average' => 3.9, 'count' => 120],
            ]);
    }

    #[Test]
    public function upstream_responses_are_cached_between_requests(): void
    {
        $this->fakeStoreResponds();

        $this->getJson('/api/products/featured')->assertOk();
        $this->getJson('/api/products/featured')->assertOk();
        $this->getJson('/api/categories')->assertOk();

        Http::assertSentCount(1);
    }

    #[Test]
    public function an_upstream_server_error_becomes_a_503_and_is_not_cached(): void
    {
        $upstreamHealthy = false;
        Http::fake(function () use (&$upstreamHealthy) {
            return $upstreamHealthy
                ? Http::response($this->fakeStoreProducts())
                : Http::response(['message' => 'boom'], 500);
        });

        $this->getJson('/api/products/featured')
            ->assertStatus(503)
            ->assertExactJson(['message' => 'The catalogue is temporarily unavailable. Please try again shortly.']);

        $upstreamHealthy = true;

        $this->getJson('/api/products/featured')->assertOk()->assertJsonCount(5, 'data');
    }

    #[Test]
    public function a_non_json_upstream_response_becomes_a_503(): void
    {
        Http::fake(['fakestore.test/products' => Http::response('<html>Just a moment...</html>', 200)]);

        $this->getJson('/api/products/featured')->assertStatus(503);
    }

    #[Test]
    public function an_upstream_connection_failure_becomes_a_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->getJson('/api/products/featured')->assertStatus(503);
    }

    #[Test]
    public function malformed_upstream_items_are_skipped_rather_than_failing_the_page(): void
    {
        $products = $this->fakeStoreProducts();
        $products[0]['price'] = null;
        $this->fakeStoreResponds($products);

        $response = $this->getJson('/api/products')->assertOk();

        $this->assertCount(19, $response->json('data'));
        $this->assertNotContains(1, $response->json('data.*.id'));
    }
}
