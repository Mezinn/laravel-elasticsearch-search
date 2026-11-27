<?php

declare(strict_types=1);

namespace App\Shared\Application;

use App\Shared\Domain\DomainEvent;

interface EventBus
{
    /**
     * Publishes events once the current database transaction commits, or right away if there is none.
     */
    public function publish(DomainEvent ...$events): void;
}
