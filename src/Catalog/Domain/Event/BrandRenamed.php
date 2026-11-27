<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\DomainEvent;

final readonly class BrandRenamed implements DomainEvent
{
    public function __construct(
        public int $brandId,
        public string $name,
    ) {}
}
