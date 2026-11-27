<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

use App\Shared\Domain\Money;

final readonly class FacetValue
{
    public function __construct(
        public string $value,
        public string $label,
        public int $count,
        public bool $selected,
        public ?Money $from = null,
        public ?Money $to = null,
    ) {}
}
