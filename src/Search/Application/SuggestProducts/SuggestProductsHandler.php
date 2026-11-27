<?php

declare(strict_types=1);

namespace App\Search\Application\SuggestProducts;

use App\Search\Domain\ProductSearchEngine;
use App\Search\Domain\Result\Suggestions;

final readonly class SuggestProductsHandler
{
    public function __construct(private ProductSearchEngine $engine) {}

    public function __invoke(SuggestProducts $query): Suggestions
    {
        return $this->engine->suggest(trim($query->prefix), $query->locale, $query->limit);
    }
}
