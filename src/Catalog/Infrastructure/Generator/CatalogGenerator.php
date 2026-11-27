<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Generator;

use App\Catalog\Infrastructure\Persistence\BrandRecord;
use App\Catalog\Infrastructure\Persistence\CategoryRecord;
use App\Catalog\Infrastructure\Persistence\ProductRecord;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Generates a synthetic but plausible multilingual catalogue.
 *
 * Rows go in through the query builder in batches: model events would be pointless
 * here, and a million single inserts are not something anyone wants to wait for.
 * The same seed always produces the same catalogue.
 *
 * @phpstan-type Translated array{en: string, de: string, pl: string}
 * @phpstan-type Leaf array{id: int, price: array{int, int}, colors: list<string>, materials: list<string>, types: list<Translated>, features: list<Translated>, brands: list<array{name: string, id: int, weight: float}>}
 */
final readonly class CatalogGenerator
{
    private const int BATCH_SIZE = 1000;

    private const string TIMESTAMP_FORMAT = 'Y-m-d H:i:s.u';

    public function __construct(private Translator $translator) {}

    /**
     * Creates brands and the two-level category tree. Safe to run repeatedly.
     */
    public function seedTaxonomy(): void
    {
        $now = Carbon::now()->format(self::TIMESTAMP_FORMAT);

        BrandRecord::query()->upsert(
            array_map(static fn (string $name): array => [
                'slug' => Str::slug($name),
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_keys(CatalogVocabulary::brands())),
            ['slug'],
            ['name', 'updated_at'],
        );

        foreach (CatalogVocabulary::departments() as $departmentSlug => $department) {
            $parent = $this->upsertCategory($departmentSlug, $department['name'], null, $now);

            foreach ($department['categories'] as $slug => $category) {
                $this->upsertCategory($slug, $category['name'], $parent, $now);
            }
        }
    }

    /**
     * @param callable(int): void $progress receives the number of rows written per batch
     */
    public function generate(int $count, int $seed, callable $progress): void
    {
        $random = new Randomizer(new Mt19937($seed));
        $leaves = $this->leafCategories();
        $labels = ['colors' => $this->labels('colors'), 'materials' => $this->labels('materials')];
        $lastId = ProductRecord::query()->toBase()->max('id');
        $sequence = is_numeric($lastId) ? (int) $lastId : 0;

        for ($written = 0; $written < $count; $written += $size) {
            $size = min(self::BATCH_SIZE, $count - $written);
            $rows = [];

            for ($i = 0; $i < $size; $i++) {
                $rows[] = $this->row(++$sequence, $this->pick($leaves, $random), $labels, $random);
            }

            ProductRecord::query()->toBase()->insert($rows);
            $progress($size);
        }
    }

    /**
     * @param Leaf $leaf
     * @param array{colors: array<string, Translated>, materials: array<string, Translated>} $labels
     * @return array<string, float|int|string|null>
     */
    private function row(int $sequence, array $leaf, array $labels, Randomizer $random): array
    {
        $brand = $this->pickWeighted($leaf['brands'], $random);
        $series = $this->pick(CatalogVocabulary::series(), $random)
            .($random->getInt(1, 100) <= 35 ? ' '.$this->pick(['100', '200', '300', '500', '700', '900'], $random) : '')
            .$this->pick(CatalogVocabulary::seriesSuffixes(), $random);
        $type = $this->pick($leaf['types'], $random);
        $colorKey = $this->pick($leaf['colors'], $random);
        $materialKey = $this->pick($leaf['materials'], $random);
        $color = $labels['colors'][$colorKey] ?? throw new RuntimeException("No label for color [{$colorKey}].");
        $material = $labels['materials'][$materialKey] ?? throw new RuntimeException("No label for material [{$materialKey}].");
        [$first, $second] = $this->pickTwo($leaf['features'], $random);
        $reviews = $this->longTail($random, alpha: 1.3, scale: 4, cap: 25_000);

        return [
            'sku' => sprintf('%s-%07d', mb_strtoupper(mb_substr(str_replace('-', '', Str::slug($brand['name'])), 0, 3)), $sequence),
            'brand_id' => $brand['id'],
            'category_id' => $leaf['id'],
            'name' => $this->json([
                'en' => "{$brand['name']} {$series} {$type['en']}, {$color['en']}",
                'de' => "{$brand['name']} {$series} {$type['de']}, {$color['de']}",
                'pl' => "{$type['pl']} {$brand['name']} {$series}, {$color['pl']}",
            ]),
            'description' => $this->json([
                'en' => "{$series} by {$brand['name']} at a glance: {$first['en']}, {$second['en']}. Material: {$material['en']}.",
                'de' => "Das Modell {$series} von {$brand['name']} im Überblick: {$first['de']}, {$second['de']}. Material: {$material['de']}.",
                'pl' => "Model {$series} marki {$brand['name']} w skrócie: {$first['pl']}, {$second['pl']}. Materiał: {$material['pl']}.",
            ]),
            'specs' => $this->json(['color' => $colorKey, 'material' => $materialKey]),
            'price_cents' => $this->price($leaf['price'][0], $leaf['price'][1], $random),
            'stock' => $random->getInt(1, 100) <= 78 ? $this->longTail($random, alpha: 1.1, scale: 20, cap: 900) + 1 : 0,
            'rating' => $reviews === 0 ? null : $this->rating($random),
            'review_count' => $reviews,
            'sales_count' => $reviews === 0 ? $this->longTail($random, alpha: 1.6, scale: 3, cap: 2_000) : $reviews * $random->getInt(6, 30),
            'created_at' => Carbon::now()->subMinutes($random->getInt(0, 3 * 365 * 24 * 60))->format(self::TIMESTAMP_FORMAT),
            'updated_at' => Carbon::now()->format(self::TIMESTAMP_FORMAT),
        ];
    }

    /**
     * @return list<Leaf>
     */
    private function leafCategories(): array
    {
        $brandIds = BrandRecord::query()->pluck('id', 'slug');
        $categoryIds = CategoryRecord::query()->pluck('id', 'slug');
        $leaves = [];

        foreach (CatalogVocabulary::departments() as $departmentSlug => $department) {
            $brands = [];
            foreach (array_keys(CatalogVocabulary::brands()) as $name) {
                if (in_array($departmentSlug, CatalogVocabulary::brands()[$name], true)) {
                    // A few big brands and a long tail of small ones.
                    $brands[] = ['name' => $name, 'id' => $this->id($brandIds->get(Str::slug($name))), 'weight' => 1 / ((count($brands) + 1) ** 0.8)];
                }
            }

            foreach ($department['categories'] as $slug => $category) {
                $leaves[] = [
                    'id' => $this->id($categoryIds->get($slug)),
                    'price' => $category['price'],
                    'colors' => $category['colors'],
                    'materials' => $category['materials'],
                    'types' => $category['types'],
                    'features' => $department['features'],
                    'brands' => $brands,
                ];
            }
        }

        return $leaves;
    }

    /**
     * @param array{en: string, de: string, pl: string} $name
     */
    private function upsertCategory(string $slug, array $name, ?int $parentId, string $now): int
    {
        CategoryRecord::query()->upsert([[
            'slug' => $slug,
            'parent_id' => $parentId,
            'name' => $this->json($name),
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['slug'], ['parent_id', 'name', 'updated_at']);

        return $this->id(CategoryRecord::query()->where('slug', $slug)->value('id'));
    }

    /**
     * @return array<string, Translated>
     */
    private function labels(string $group): array
    {
        $labels = [];

        foreach (['en', 'de', 'pl'] as $locale) {
            $translations = $this->translator->get("attributes.{$group}", [], $locale);

            if (! is_array($translations)) {
                throw new RuntimeException("Missing lang/{$locale}/attributes.php entries for {$group}.");
            }

            foreach ($translations as $key => $label) {
                $labels[(string) $key][$locale] = is_string($label) ? $label : (string) $key;
            }
        }

        return array_map(static fn (array $l): array => [
            'en' => $l['en'] ?? '',
            'de' => $l['de'] ?? '',
            'pl' => $l['pl'] ?? '',
        ], $labels);
    }

    private function price(int $min, int $max, Randomizer $random): int
    {
        // Log-uniform: within a category, cheap items are more common than expensive ones.
        $euros = exp(log($min) + (log($max) - log($min)) * $random->nextFloat());

        return $euros < 100
            ? (int) floor($euros) * 100 + 99
            : (int) floor($euros / 10) * 1000 + 999;
    }

    private function rating(Randomizer $random): float
    {
        // Box-Muller around 4.2, like most review distributions.
        $gauss = sqrt(-2 * log(max($random->nextFloat(), 1e-9))) * cos(2 * M_PI * $random->nextFloat());

        return round(min(5.0, max(1.0, 4.2 + $gauss * 0.55)), 1);
    }

    private function longTail(Randomizer $random, float $alpha, int $scale, int $cap): int
    {
        $u = max($random->nextFloat(), 1e-9);

        return (int) min($cap, floor(($u ** (-1 / $alpha) - 1) * $scale));
    }

    /**
     * @template T
     *
     * @param list<T> $items
     * @return T
     */
    private function pick(array $items, Randomizer $random): mixed
    {
        return $items[$random->getInt(0, max(0, count($items) - 1))] ?? throw new RuntimeException('Cannot pick from an empty list.');
    }

    /**
     * Two different items.
     *
     * @template T
     *
     * @param list<T> $items
     * @return array{T, T}
     */
    private function pickTwo(array $items, Randomizer $random): array
    {
        $count = max(1, count($items));
        $first = $random->getInt(0, $count - 1);
        $second = ($first + $random->getInt(1, max(1, $count - 1))) % $count;

        return [
            $items[$first] ?? throw new RuntimeException('Need at least two items.'),
            $items[$second] ?? throw new RuntimeException('Need at least two items.'),
        ];
    }

    /**
     * @param list<array{name: string, id: int, weight: float}> $weighted
     * @return array{name: string, id: int, weight: float}
     */
    private function pickWeighted(array $weighted, Randomizer $random): array
    {
        $roll = $random->nextFloat() * array_sum(array_column($weighted, 'weight'));

        foreach ($weighted as $item) {
            $roll -= $item['weight'];
            if ($roll <= 0) {
                return $item;
            }
        }

        return $weighted[count($weighted) - 1] ?? throw new RuntimeException('No brands for a department.');
    }

    private function id(mixed $value): int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw new RuntimeException('Taxonomy is missing; run seedTaxonomy() first.');
        }

        return (int) $value;
    }

    /**
     * @param array<string, string> $value
     */
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
