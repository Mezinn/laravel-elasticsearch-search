<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * @phpstan-require-implements AggregateRoot
 */
trait RecordsEvents
{
    /** @var list<DomainEvent> */
    private array $events = [];

    /**
     * @return list<DomainEvent>
     */
    public function pullEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    private function record(DomainEvent $event): void
    {
        $this->events[] = $event;
    }
}
