<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Catalog;

use App\Search\Application\SyncProducts\CatalogProductIds;
use App\Shared\Infrastructure\Elasticsearch\Search\Payload;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use JsonException;
use UnexpectedValueException;

/**
 * Reads products from the catalogue tables for indexing. This is Search's anti-corruption
 * layer: one join instead of hydrating Catalog aggregates, which also keeps a full reindex fast.
 */
final readonly class CatalogReader implements CatalogProductIds
{
    public function __construct(private ConnectionInterface $db) {}

    public function count(): int
    {
        return $this->db->table('products')->count();
    }

    /**
     * @param list<int> $ids
     * @return list<ProductSnapshot>
     */
    public function snapshots(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->map($this->query()->whereIn('p.id', $ids)->get()->all());
    }

    /**
     * All products in id order, $size at a time.
     *
     * @param positive-int $size
     * @return iterable<list<ProductSnapshot>>
     */
    public function chunks(int $size): iterable
    {
        $lastId = 0;

        do {
            $rows = $this->query()->where('p.id', '>', $lastId)->orderBy('p.id')->limit($size)->get()->all();
            $chunk = $this->map($rows);

            if ($chunk !== []) {
                $lastId = $chunk[count($chunk) - 1]->id;
                yield $chunk;
            }
        } while (count($chunk) === $size);
    }

    public function ofBrand(int $brandId, int $chunkSize): iterable
    {
        $lastId = 0;

        do {
            $ids = array_values(array_map(
                static fn (mixed $id): int => is_numeric($id) ? (int) $id : throw new UnexpectedValueException('Non-numeric product id.'),
                $this->db->table('products')->where('brand_id', $brandId)->where('id', '>', $lastId)->orderBy('id')->limit($chunkSize)->pluck('id')->all(),
            ));

            if ($ids !== []) {
                $lastId = $ids[count($ids) - 1];
                yield $ids;
            }
        } while (count($ids) === $chunkSize);
    }

    /**
     * Product names in one locale, for building realistic benchmark queries.
     *
     * @param positive-int $limit
     * @return list<string>
     */
    public function sampleNames(string $locale, int $limit): array
    {
        $names = [];

        foreach ($this->db->table('products')->orderBy('id')->limit($limit)->pluck('name') as $name) {
            $texts = is_string($name) ? self::json($name) : [];

            if (isset($texts[$locale])) {
                $names[] = $texts[$locale];
            }
        }

        return $names;
    }

    /**
     * @return array<string, string> brand slug => name
     */
    public function brandNames(): array
    {
        $names = [];

        foreach ($this->db->table('brands')->get(['slug', 'name']) as $row) {
            $row = Payload::of(get_object_vars($row));
            $names[$row->string('slug')] = $row->string('name');
        }

        return $names;
    }

    /**
     * @return array<string, array<string, string>> category slug => locale => name
     */
    public function categoryNames(): array
    {
        $names = [];

        foreach ($this->db->table('categories')->get(['slug', 'name']) as $row) {
            $row = Payload::of(get_object_vars($row));
            $names[$row->string('slug')] = self::json($row->string('name'));
        }

        return $names;
    }

    private function query(): Builder
    {
        return $this->db->table('products', 'p')
            ->join('brands as b', 'b.id', '=', 'p.brand_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as d', 'd.id', '=', 'c.parent_id')
            ->select([
                'p.*',
                'b.slug as brand_slug',
                'b.name as brand_name',
                'c.slug as category_slug',
                'c.name as category_name',
                'd.slug as department_slug',
            ]);
    }

    /**
     * @param array<array-key, mixed> $rows
     * @return list<ProductSnapshot>
     */
    private function map(array $rows): array
    {
        return array_values(array_map(static function (mixed $row): ProductSnapshot {
            $columns = is_object($row) ? get_object_vars($row) : [];
            $row = Payload::of($columns);
            $rating = $columns['rating'] ?? null;
            $specs = self::json($row->string('specs'));

            return new ProductSnapshot(
                id: $row->int('id'),
                sku: $row->string('sku'),
                name: self::json($row->string('name')),
                description: self::json($row->string('description')),
                brandSlug: $row->string('brand_slug'),
                brandName: $row->string('brand_name'),
                categorySlug: $row->string('category_slug'),
                categoryName: self::json($row->string('category_name')),
                departmentSlug: $row->nullableString('department_slug') ?? $row->string('category_slug'),
                color: $specs['color'] ?? '',
                material: $specs['material'] ?? '',
                priceCents: $row->int('price_cents'),
                stock: $row->int('stock'),
                rating: is_numeric($rating) ? (float) $rating : null,
                reviewCount: $row->int('review_count'),
                salesCount: $row->int('sales_count'),
                createdAt: Carbon::parse($row->string('created_at'))->toIso8601String(),
                version: (int) Carbon::parse($row->string('updated_at'))->format('Uu'),
            );
        }, $rows));
    }

    /**
     * @return array<string, string>
     */
    private static function json(string $value): array
    {
        try {
            $decoded = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new UnexpectedValueException('Invalid JSON in a catalogue column.', previous: $e);
        }

        if (! is_array($decoded)) {
            throw new UnexpectedValueException('Expected a JSON object in a catalogue column.');
        }

        $texts = [];

        foreach ($decoded as $key => $text) {
            if (is_string($text)) {
                $texts[(string) $key] = $text;
            }
        }

        return $texts;
    }
}
