<?php

namespace Tests\Unit;

use App\Catalogue\FakeStore\FakeStoreProductMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FakeStoreProductMapperTest extends TestCase
{
    private FakeStoreProductMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new FakeStoreProductMapper('AUD');
    }

    #[Test]
    public function it_maps_a_fake_store_product(): void
    {
        $product = $this->mapper->map([
            'id' => 2,
            'title' => 'Mens Casual Premium Slim Fit T-Shirts ',
            'price' => 22.3,
            'description' => 'Slim-fitting style.',
            'category' => "men's clothing",
            'image' => 'https://fakestoreapi.com/img/2.jpg',
            'rating' => ['rate' => 4.1, 'count' => 259],
        ]);

        $this->assertNotNull($product);
        $this->assertSame(2, $product->id);
        $this->assertSame('Mens Casual Premium Slim Fit T-Shirts', $product->title);
        $this->assertSame(2230, $product->priceCents);
        $this->assertSame('AUD', $product->currency);
        $this->assertSame("Men's clothing", $product->category->name);
        $this->assertSame('mens-clothing', $product->category->slug);
        $this->assertSame('https://fakestoreapi.com/img/2.jpg', $product->imageUrl);
        $this->assertSame(4.1, $product->ratingAverage);
        $this->assertSame(259, $product->ratingCount);
    }

    /**
     * Float prices that a naive (int) ($price * 100) would get wrong by a cent.
     */
    #[Test]
    #[DataProvider('prices')]
    public function it_converts_prices_to_whole_cents(float|int $price, int $expectedCents): void
    {
        $product = $this->mapper->map($this->validItem(['price' => $price]));

        $this->assertSame($expectedCents, $product?->priceCents);
    }

    public static function prices(): array
    {
        return [
            'two decimals' => [109.95, 10995],
            'float that multiplies to x.9999' => [9.85, 985],
            'one decimal' => [22.3, 2230],
            'integer' => [695, 69500],
            'free' => [0, 0],
        ];
    }

    #[Test]
    public function missing_rating_description_and_image_fall_back_to_safe_defaults(): void
    {
        $product = $this->mapper->map([
            'id' => 7,
            'title' => 'Bare product',
            'price' => 5,
            'category' => 'electronics',
        ]);

        $this->assertNotNull($product);
        $this->assertSame('', $product->description);
        $this->assertNull($product->imageUrl);
        $this->assertSame(0.0, $product->ratingAverage);
        $this->assertSame(0, $product->ratingCount);
    }

    #[Test]
    #[DataProvider('unusableItems')]
    public function it_rejects_items_we_cannot_render(array $overrides): void
    {
        $this->assertNull($this->mapper->map($this->validItem($overrides)));
    }

    public static function unusableItems(): array
    {
        return [
            'no id' => [['id' => null]],
            'string id' => [['id' => '3']],
            'zero id' => [['id' => 0]],
            'blank title' => [['title' => '  ']],
            'non numeric price' => [['price' => 'free']],
            'negative price' => [['price' => -1]],
            'no category' => [['category' => null]],
        ];
    }

    private function validItem(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'title' => 'Thing',
            'price' => 10,
            'description' => 'A thing',
            'category' => 'electronics',
            'image' => 'https://example.test/thing.png',
            'rating' => ['rate' => 4, 'count' => 10],
        ], $overrides);
    }
}
