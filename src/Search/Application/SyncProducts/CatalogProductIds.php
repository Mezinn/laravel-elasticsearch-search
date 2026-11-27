<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

interface CatalogProductIds
{
    /**
     * @param positive-int $chunkSize
     * @return iterable<non-empty-list<int>>
     */
    public function ofBrand(int $brandId, int $chunkSize): iterable;
}
