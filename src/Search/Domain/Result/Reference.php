<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

/**
 * A slug with its display name, e.g. a product's brand or category.
 */
final readonly class Reference
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {}
}
