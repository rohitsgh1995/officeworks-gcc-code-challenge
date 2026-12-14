<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['catalogue.featured_ids' => [1, 3, 5, 11, 17]]);
        $this->fakeStoreResponds();
    }

    #[Test]
    public function it_lists_categories_sorted_by_name(): void
    {
        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['slug' => 'electronics', 'name' => 'Electronics'],
                ['slug' => 'jewelery', 'name' => 'Jewelery'],
                ['slug' => 'mens-clothing', 'name' => "Men's clothing"],
                ['slug' => 'womens-clothing', 'name' => "Women's clothing"],
            ]]);
    }

    #[Test]
    public function a_category_shows_its_top_rated_products_then_the_rest(): void
    {
        // Electronics is ids 9-14. 11 is curated; the rest rank by rating then count:
        // 12 (4.8, 400), 9 (3.3), 10 (2.9, 470), 13 (2.9, 250), 14 (2.2).
        $response = $this->getJson('/api/categories/electronics');

        $response->assertOk()->assertJsonPath('data.category', ['slug' => 'electronics', 'name' => 'Electronics']);
        $this->assertSame([11, 12, 9], $response->json('data.top_rated.*.id'));
        $this->assertSame([10, 13, 14], $response->json('data.more.*.id'));
    }

    #[Test]
    public function multiple_curated_products_in_a_category_keep_their_curated_order(): void
    {
        $response = $this->getJson('/api/categories/mens-clothing');

        $this->assertSame([1, 3, 2], $response->json('data.top_rated.*.id'));
        $this->assertSame([4], $response->json('data.more.*.id'));
    }

    #[Test]
    public function an_unknown_category_is_a_json_404(): void
    {
        $this->getJson('/api/categories/garden')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Category not found.']);
    }
}
