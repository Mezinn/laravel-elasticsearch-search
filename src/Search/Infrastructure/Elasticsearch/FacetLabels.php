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
 *
 * Labels are read from the shared cache once per instance, i.e. once per request, not once
 * per facet bucket: a search labels around 70 buckets.
 */
final class FacetLabels
{
    private const string BRANDS_KEY = 'search:labels:brands';

    private const string CATEGORIES_KEY = 'search:labels:categories';

    /** @var array<string, string>|null */
    private ?array $brands = null;

    /** @var array<string, array<string, string>>|null */
    private ?array $categories = null;

    public function __construct(
        private readonly Cache $cache,
        private readonly CatalogReader $catalog,
        private readonly Translator $translator,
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
        $this->brands = null;
        $this->categories = null;
    }

    /**
     * @return array<string, string>
     */
    private function brands(): array
    {
        return $this->brands ??= $this->cache->rememberForever(self::BRANDS_KEY, fn (): array => $this->catalog->brandNames());
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function categories(): array
    {
        return $this->categories ??= $this->cache->rememberForever(self::CATEGORIES_KEY, fn (): array => $this->catalog->categoryNames());
    }

    private function translation(string $key, Locale $locale): ?string
    {
        $text = $this->translator->get($key, [], $locale->value);

        return is_string($text) && $text !== $key ? $text : null;
    }
}
