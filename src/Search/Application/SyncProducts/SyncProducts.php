<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

final readonly class SyncProducts
{
    /**
     * @param list<int> $productIds
     */
    public function __construct(public array $productIds) {}
}
