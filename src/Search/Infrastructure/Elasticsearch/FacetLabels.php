<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Domain\Result\FacetName;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Translation\Translator;

/**
 * Display labels for facet values. The index stores slugs and keys only, so renaming a brand
 * doesn't change facet keys and responses stay small.
 */
final readonly class FacetLabels
{
    private const string BRANDS_KEY = 'search:labels:brands';

    private const string CATEGORIES_KEY = 'search:labels:categories';

    public function __construct(
        private Cache $cache,
        private CatalogReader $catalog,
        private Translator $translator,
    ) {}

    public function label(FacetName $facet, string $value, Locale $locale): string
    {
        $label = match ($facet) {
            FacetName::Brand => $this->brands()[$value] ?? null,
            FacetName::Department, FacetName::Category => $this->categories()[$value][$locale->value] ?? null,
            FacetName::Color => $this->translation("attributes.colors.{$value}", $locale),
            FacetName::Material => $this->translation("attributes.materials.{$value}", $locale),
            FacetName::Price => null,
        };

        $label ??= $value;

        return mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1);
    }

    public function priceLabel(?Money $from, ?Money $to): string
    {
        if ($from === null) {
            return $to === null ? 'Any price' : sprintf('< €%d', $to->euros());
        }

        return $to === null ? sprintf('€%d+', $from->euros()) : sprintf('€%d–%d', $from->euros(), $to->euros());
    }

    public function flush(): void
    {
        $this->cache->forget(self::BRANDS_KEY);
        $this->cache->forget(self::CATEGORIES_KEY);
    }

    /**
     * @return array<string, string>
     */
    private function brands(): array
    {
        return $this->cache->rememberForever(self::BRANDS_KEY, fn (): array => $this->catalog->brandNames());
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function categories(): array
    {
        return $this->cache->rememberForever(self::CATEGORIES_KEY, fn (): array => $this->catalog->categoryNames());
    }

    private function translation(string $key, Locale $locale): ?string
    {
        $text = $this->translator->get($key, [], $locale->value);

        return is_string($text) && $text !== $key ? $text : null;
    }
}
