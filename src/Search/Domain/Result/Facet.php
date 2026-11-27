<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

final readonly class Facet
{
    /**
     * @param list<FacetValue> $values
     */
    public function __construct(
        public FacetName $name,
        public array $values,
    ) {}
}
