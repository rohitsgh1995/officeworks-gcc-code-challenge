<?php

namespace Tests\Unit;

use App\Catalogue\Category;
use App\Catalogue\Product;
use App\Catalogue\TopRatedRanking;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TopRatedRankingTest extends TestCase
{
    #[Test]
    public function curated_products_come_first_in_the_order_they_were_listed(): void
    {
        $ranking = new TopRatedRanking([30, 10], featuredLimit: 5, categoryTopRatedLimit: 3);

        $ranked = $ranking->rank([
            $this->product(10, rating: 1.0),
            $this->product(20, rating: 5.0),
            $this->product(30, rating: 2.0),
        ]);

        $this->assertSame([30, 10, 20], $this->ids($ranked));
    }

    #[Test]
    public function uncurated_products_are_ordered_by_rating_then_rating_count_then_id(): void
    {
        $ranking = new TopRatedRanking([], featuredLimit: 5, categoryTopRatedLimit: 3);

        $ranked = $ranking->rank([
            $this->product(4, rating: 4.0, count: 10),
            $this->product(3, rating: 4.5, count: 10),
            $this->product(2, rating: 4.0, count: 99),
            $this->product(1, rating: 4.0, count: 10),
        ]);

        $this->assertSame([3, 2, 1, 4], $this->ids($ranked));
    }

    #[Test]
    public function featured_returns_exactly_the_curated_picks_when_all_of_them_exist(): void
    {
        $ranking = new TopRatedRanking([5, 4, 3, 2, 1], featuredLimit: 5, categoryTopRatedLimit: 3);
        $products = array_map(fn (int $id): Product => $this->product($id, rating: 5.0), range(1, 8));

        $this->assertSame([5, 4, 3, 2, 1], $this->ids($ranking->featured($products)));
    }

    #[Test]
    public function featured_tops_up_from_ratings_when_a_curated_id_no_longer_exists(): void
    {
        $ranking = new TopRatedRanking([99, 1], featuredLimit: 3, categoryTopRatedLimit: 3);

        $featured = $ranking->featured([
            $this->product(1, rating: 1.0),
            $this->product(2, rating: 3.0),
            $this->product(3, rating: 4.0),
            $this->product(4, rating: 2.0),
        ]);

        $this->assertSame([1, 3, 2], $this->ids($featured));
    }

    #[Test]
    public function category_split_puts_the_top_ranked_products_first_and_keeps_the_rest(): void
    {
        $ranking = new TopRatedRanking([4], featuredLimit: 5, categoryTopRatedLimit: 2);

        $split = $ranking->splitForCategory([
            $this->product(1, rating: 3.0),
            $this->product(2, rating: 5.0),
            $this->product(3, rating: 1.0),
            $this->product(4, rating: 2.0),
        ]);

        $this->assertSame([4, 2], $this->ids($split['top_rated']));
        $this->assertSame([1, 3], $this->ids($split['more']));
    }

    #[Test]
    public function category_split_with_fewer_products_than_the_limit_has_nothing_more(): void
    {
        $ranking = new TopRatedRanking([], featuredLimit: 5, categoryTopRatedLimit: 3);

        $split = $ranking->splitForCategory([$this->product(1), $this->product(2)]);

        $this->assertCount(2, $split['top_rated']);
        $this->assertSame([], $split['more']);
    }

    private function product(int $id, float $rating = 3.0, int $count = 100): Product
    {
        return new Product(
            id: $id,
            title: "Product {$id}",
            description: '',
            priceCents: 1000,
            currency: 'AUD',
            category: new Category('things', 'Things'),
            imageUrl: null,
            ratingAverage: $rating,
            ratingCount: $count,
        );
    }

    /**
     * @param  list<Product>  $products
     * @return list<int>
     */
    private function ids(array $products): array
    {
        return array_map(fn (Product $product): int => $product->id, $products);
    }
}
