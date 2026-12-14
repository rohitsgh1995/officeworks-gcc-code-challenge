<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductShowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeStoreResponds();
    }

    #[Test]
    public function it_returns_the_product_details(): void
    {
        $this->getJson('/api/products/5')
            ->assertOk()
            ->assertJsonPath('data.id', 5)
            ->assertJsonPath('data.title', "John Hardy Women's Legends Naga Gold & Silver Dragon Station Chain Bracelet")
            ->assertJsonPath('data.price.amount_cents', 69500)
            ->assertJsonPath('data.category.slug', 'jewelery');
    }

    /**
     * Fake Store itself answers 200 with an empty body for unknown ids; we must not.
     */
    #[Test]
    public function an_unknown_product_is_a_json_404(): void
    {
        $this->getJson('/api/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Product not found.']);
    }

    #[Test]
    public function a_non_numeric_id_is_a_404_without_calling_upstream(): void
    {
        $this->getJson('/api/products/abc')->assertNotFound()->assertJsonStructure(['message']);

        Http::assertNothingSent();
    }
}
