<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

/**
 * Typo tolerance for match queries.
 */
final readonly class Fuzziness
{
    private function __construct(
        private string $distance,
        private int $prefixLength,
        private int $maxExpansions,
    ) {}

    /**
     * "AUTO" allows no edit for 1–2 characters, one for 3–5 and two above. Keeping the first
     * character exact matches what people expect and cuts the number of expanded terms a lot.
     */
    public static function auto(int $prefixLength = 1, int $maxExpansions = 50): self
    {
        return new self('AUTO', $prefixLength, $maxExpansions);
    }

    /**
     * @return array{fuzziness: string, prefix_length: int, max_expansions: int}
     */
    public function toArray(): array
    {
        return [
            'fuzziness' => $this->distance,
            'prefix_length' => $this->prefixLength,
            'max_expansions' => $this->maxExpansions,
        ];
    }
}
