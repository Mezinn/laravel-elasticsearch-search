<?php

declare(strict_types=1);

use App\Search\Domain\Result\SearchResult;

it('marks a fuzzy retry and adds up the time of both passes', function (): void {
    $retry = (new SearchResult([], [], total: 3, totalIsExact: true, tookMs: 12))->asFuzzyRetryOf(4);

    expect($retry->fuzzy)->toBeTrue()
        ->and($retry->tookMs)->toBe(16)
        ->and($retry->total)->toBe(3)
        ->and((new SearchResult([], [], 0, true, 1))->isEmpty())->toBeTrue();
});
