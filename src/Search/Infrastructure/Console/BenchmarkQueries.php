<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Console;

use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Shared\Domain\Locale;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Generates varied, realistic query input for the benchmark from the indexed catalogue itself.
 */
final readonly class BenchmarkQueries
{
    /**
     * @param non-empty-list<string> $words
     * @param non-empty-list<string> $phrases
     * @param non-empty-list<string> $brands
     * @param non-empty-list<string> $categories
     * @param non-empty-list<string> $compoundParts
     */
    private function __construct(
        private Randomizer $random,
        private array $words,
        private array $phrases,
        private array $brands,
        private array $categories,
        private array $compoundParts,
    ) {}

    /**
     * @param list<string> $germanCompoundWords
     */
    public static function fromCatalog(CatalogReader $catalog, array $germanCompoundWords, int $seed): self
    {
        $words = [];
        $phrases = [];

        foreach ($catalog->sampleNames(Locale::English->value, 2000) as $name) {
            // "Brand Series Type Words, Colour": the product type words are the interesting part.
            $type = mb_strtolower((string) preg_replace('/[^\pL\s-]/u', '', explode(',', $name)[0]));
            $long = array_values(array_filter(explode(' ', $type), static fn (string $word): bool => mb_strlen($word) >= 5));
            array_push($words, ...$long);

            if (count($long) >= 2) {
                $phrases[] = implode(' ', array_slice($long, -2));
            }
        }

        return new self(
            new Randomizer(new Mt19937($seed)),
            self::nonEmpty(array_values(array_unique($words))),
            self::nonEmpty(array_values(array_unique($phrases))),
            self::nonEmpty(array_keys($catalog->brandNames())),
            self::nonEmpty(array_keys($catalog->categoryNames())),
            self::nonEmpty(array_values(array_filter($germanCompoundWords, static fn (string $word): bool => mb_strlen($word) >= 4))),
        );
    }

    public function word(): string
    {
        return $this->pick($this->words);
    }

    public function phrase(): string
    {
        return $this->pick($this->phrases);
    }

    public function brand(): string
    {
        return $this->pick($this->brands);
    }

    public function category(): string
    {
        return $this->pick($this->categories);
    }

    public function compoundPart(): string
    {
        return $this->pick($this->compoundParts);
    }

    public function prefix(): string
    {
        return mb_substr($this->word(), 0, $this->random->getInt(3, 6));
    }

    public function number(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    /**
     * A word with one random edit (drop, swap or replace a character), never the first one.
     */
    public function typo(): string
    {
        $chars = mb_str_split($this->word());
        $at = $this->random->getInt(1, max(1, count($chars) - 2));

        match ($this->random->getInt(0, 2)) {
            0 => array_splice($chars, $at, 1),
            1 => [$chars[$at], $chars[$at + 1]] = [$chars[$at + 1] ?? '', $chars[$at] ?? ''],
            default => $chars[$at] = chr($this->random->getInt(97, 122)),
        };

        return implode('', $chars);
    }

    /**
     * @param non-empty-list<string> $items
     */
    private function pick(array $items): string
    {
        return $items[$this->random->getInt(0, count($items) - 1)] ?? $items[0];
    }

    /**
     * @param list<string> $items
     * @return non-empty-list<string>
     */
    private static function nonEmpty(array $items): array
    {
        return $items === [] ? throw new RuntimeException('The catalogue is empty; run catalog:generate and search:reindex first.') : $items;
    }
}
