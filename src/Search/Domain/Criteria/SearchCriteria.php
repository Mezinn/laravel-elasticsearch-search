<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Locale;

final readonly class SearchCriteria
{
    public const int MAX_TEXT_LENGTH = 200;

    /**
     * @param non-empty-string|null $text
     */
    private function __construct(
        private ?string $text,
        private Locale $locale,
        private FacetSelection $selection,
        private ?PriceRange $price,
        private bool $inStockOnly,
        private Sort $sort,
        private Page $page,
    ) {}

    public static function create(
        ?string $text = null,
        Locale $locale = Locale::English,
        ?FacetSelection $selection = null,
        ?PriceRange $price = null,
        bool $inStockOnly = false,
        Sort $sort = Sort::Relevance,
        ?Page $page = null,
    ): self {
        $text = trim((string) $text);

        if (mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            throw new InvalidValue(sprintf('Search text must be at most %d characters.', self::MAX_TEXT_LENGTH));
        }

        return new self(
            $text === '' ? null : $text,
            $locale,
            $selection ?? FacetSelection::none(),
            $price,
            $inStockOnly,
            $sort,
            $page ?? Page::first(),
        );
    }

    /**
     * @return non-empty-string|null
     */
    public function text(): ?string
    {
        return $this->text;
    }

    public function locale(): Locale
    {
        return $this->locale;
    }

    public function selection(): FacetSelection
    {
        return $this->selection;
    }

    public function price(): ?PriceRange
    {
        return $this->price;
    }

    public function inStockOnly(): bool
    {
        return $this->inStockOnly;
    }

    public function sort(): Sort
    {
        return $this->sort;
    }

    public function page(): Page
    {
        return $this->page;
    }
}
