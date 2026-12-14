<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeStoreResponds();
    }

    /**
     * Expected ids were worked out from the fixture independently of the implementation.
     */
    #[Test]
    #[DataProvider('searches')]
    public function it_only_returns_products_whose_text_matches_the_term(string $term, array $expectedIds): void
    {
        $response = $this->getJson('/api/products?q='.urlencode($term));

        $response->assertOk();
        $this->assertSame($expectedIds, $response->json('data.*.id'));
    }

    public static function searches(): array
    {
        return [
            'title match' => ['backpack', [1]],
            'case-insensitive' => ['BackPack', [1]],
            'matches description as well as title' => ['ssd', [10, 11]],
            'every word must match' => ['women jacket', [15, 16, 17]],
            'word order does not matter' => ['jacket women', [15, 16, 17]],
            'extra whitespace is ignored' => ['  rain   jacket ', [17]],
            'matches category name' => ['clothing', [1, 2, 3, 4, 15, 16, 17, 18, 19, 20]],
            'no match' => ['zzzz', []],
        ];
    }

    #[Test]
    public function a_blank_term_returns_the_whole_catalogue(): void
    {
        $this->getJson('/api/products?q=%20%20')->assertOk()->assertJsonCount(20, 'data');
        $this->getJson('/api/products')->assertOk()->assertJsonCount(20, 'data');
    }

    #[Test]
    public function an_overly_long_term_is_rejected(): void
    {
        $this->getJson('/api/products?q='.str_repeat('a', 101))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    }
}
