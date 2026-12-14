<?php

declare(strict_types=1);

namespace App\Catalogue;

/**
 * Single definition of "top rated" used by the home and category pages:
 * the owner's curated picks first (in the order they were listed), then everything else
 * by customer rating, then by number of ratings, then by id so the order is stable.
 */
final readonly class TopRatedRanking
{
    /** @var array<int, int> product id => curated position */
    private array $curatedPositions;

    /**
     * @param  list<int>  $curatedIds
     */
    public function __construct(
        array $curatedIds,
        private int $featuredLimit,
        private int $categoryTopRatedLimit,
    ) {
        $this->curatedPositions = array_flip($curatedIds);
    }

    /**
     * @param  list<Product>  $products
     * @return list<Product>
     */
    public function rank(array $products): array
    {
        usort($products, function (Product $a, Product $b): int {
            $aPosition = $this->curatedPositions[$a->id] ?? null;
            $bPosition = $this->curatedPositions[$b->id] ?? null;

            if ($aPosition !== null || $bPosition !== null) {
                return ($aPosition ?? PHP_INT_MAX) <=> ($bPosition ?? PHP_INT_MAX);
            }

            return [$b->ratingAverage, $b->ratingCount, $a->id]
                <=> [$a->ratingAverage, $a->ratingCount, $b->id];
        });

        return $products;
    }

    /**
     * @param  list<Product>  $products
     * @return list<Product>
     */
    public function featured(array $products): array
    {
        return array_slice($this->rank($products), 0, $this->featuredLimit);
    }

    /**
     * @param  list<Product>  $products  products in one category
     * @return array{top_rated: list<Product>, more: list<Product>}
     */
    public function splitForCategory(array $products): array
    {
        $ranked = $this->rank($products);

        return [
            'top_rated' => array_slice($ranked, 0, $this->categoryTopRatedLimit),
            'more' => array_slice($ranked, $this->categoryTopRatedLimit),
        ];
    }
}
