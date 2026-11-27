<?php

declare(strict_types=1);

use App\Shared\Application\EventBus;
use App\Shared\Domain\DomainEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

final readonly class SomethingHappened implements DomainEvent {}

it('publishes right away outside a transaction', function (): void {
    Event::fake([SomethingHappened::class]);

    app(EventBus::class)->publish(new SomethingHappened);

    Event::assertDispatchedTimes(SomethingHappened::class, 1);
});

it('holds events until the transaction commits', function (): void {
    Event::fake([SomethingHappened::class]);

    DB::transaction(function (): void {
        app(EventBus::class)->publish(new SomethingHappened);

        Event::assertNotDispatched(SomethingHappened::class);
    });

    Event::assertDispatchedTimes(SomethingHappened::class, 1);
});

it('drops events when the transaction rolls back', function (): void {
    Event::fake([SomethingHappened::class]);

    try {
        DB::transaction(function (): void {
            app(EventBus::class)->publish(new SomethingHappened);

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(SomethingHappened::class);
});
