<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Index;

use App\Shared\Infrastructure\Elasticsearch\Search\Payload;

/**
 * Outcome of a _bulk request. Version conflicts are counted separately from failures:
 * with external versioning they mean "the index already holds a newer copy".
 */
final readonly class BulkResponse
{
    /**
     * @param list<string> $failures
     */
    private function __construct(
        public int $written,
        public int $stale,
        public array $failures,
    ) {}

    public static function empty(): self
    {
        return new self(0, 0, []);
    }

    /**
     * @param array<array-key, mixed> $raw decoded _bulk response
     */
    public static function fromArray(array $raw): self
    {
        $written = 0;
        $stale = 0;
        $failures = [];

        foreach (Payload::of($raw)->objects('items') as $item) {
            $action = $item->keys()[0] ?? 'unknown';
            $result = $item->object($action);
            $status = $result->int('status');

            if ($status < 300 || ($status === 404 && $action === 'delete')) {
                $written++;
            } elseif ($status === 409) {
                $stale++;
            } else {
                $failures[] = sprintf('%s %s in %s: HTTP %d', $action, $result->string('_id'), $result->string('_index'), $status);
            }
        }

        return new self($written, $stale, $failures);
    }

    public function merge(self $other): self
    {
        return new self($this->written + $other->written, $this->stale + $other->stale, [...$this->failures, ...$other->failures]);
    }

    public function failed(): bool
    {
        return $this->failures !== [];
    }
}
