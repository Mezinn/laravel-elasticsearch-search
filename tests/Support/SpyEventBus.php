<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Shared\Application\EventBus;
use App\Shared\Domain\DomainEvent;

final class SpyEventBus implements EventBus
{
    /** @var list<DomainEvent> */
    public array $published = [];

    public function publish(DomainEvent ...$events): void
    {
        array_push($this->published, ...$events);
    }
}
