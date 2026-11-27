<?php

declare(strict_types=1);

namespace App\Search\Application\SearchProducts;

use App\Search\Domain\Criteria\SearchCriteria;

final readonly class SearchProducts
{
    public function __construct(public SearchCriteria $criteria) {}
}
