<?php

$ids = static fn (?string $value): array => array_values(array_unique(array_filter(
    array_map('intval', explode(',', (string) $value)),
    static fn (int $id): bool => $id > 0,
)));

return [

    // Which ProductRepository implementation to bind. Only "fakestore" exists today.
    'driver' => env('CATALOGUE_DRIVER', 'fakestore'),

    'currency' => env('CATALOGUE_CURRENCY', 'AUD'),

    // Seconds to keep the upstream product list before fetching it again.
    'cache_ttl' => (int) env('CATALOGUE_CACHE_TTL', 600),

    // Products the owner has picked as "top rated", in display order. These always rank
    // ahead of products ranked by customer rating.
    'featured_ids' => $ids(env('CATALOGUE_FEATURED_IDS', '1,3,5,11,17')),

    'featured_limit' => 5,

    'category_top_rated_limit' => 3,

    'fakestore' => [
        'base_url' => env('FAKESTORE_BASE_URL', 'https://fakestoreapi.com'),
        'timeout' => (int) env('FAKESTORE_TIMEOUT', 5),
    ],

];
