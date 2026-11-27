<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\DomainEvent;

final readonly class ProductRemoved implements DomainEvent
{
    public function __construct(public int $productId) {}
}
