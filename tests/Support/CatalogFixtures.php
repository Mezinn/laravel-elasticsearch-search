<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\Infrastructure\Persistence\BrandRecord;
use App\Catalog\Infrastructure\Persistence\CategoryRecord;
use App\Catalog\Infrastructure\Persistence\ProductRecord;

/**
 * A small hand-written catalogue for integration and feature tests. Small enough to reason
 * about exact results, but it covers synonyms, compounds, diacritics and multi-select facets.
 */
final class CatalogFixtures
{
    /**
     * @return array<string, ProductRecord>
     */
    public static function seed(): array
    {
        $kestrel = self::brand('kestrel-audio', 'Kestrel Audio');
        $nordvik = self::brand('nordvik', 'Nordvik');
        $altura = self::brand('altura', 'Altura');

        $electronics = self::category('electronics', ['en' => 'Electronics', 'de' => 'Elektronik', 'pl' => 'Elektronika']);
        $headphones = self::category('headphones', ['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki'], $electronics);
        $shoes = self::category('shoes', ['en' => 'Shoes', 'de' => 'Schuhe', 'pl' => 'Obuwie']);
        $running = self::category('running-shoes', ['en' => 'Running Shoes', 'de' => 'Laufschuhe', 'pl' => 'Buty do biegania'], $shoes);
        $furniture = self::category('furniture', ['en' => 'Furniture', 'de' => 'Möbel', 'pl' => 'Meble']);
        $sofas = self::category('sofas', ['en' => 'Sofas', 'de' => 'Sofas', 'pl' => 'Sofy'], $furniture);

        return [
            'kestrel' => self::product('KES-0000001', $kestrel, $headphones, [
                'en' => 'Kestrel Audio Aero Wireless Headphones, Black',
                'de' => 'Kestrel Audio Aero Kabellose Kopfhörer, Schwarz',
                'pl' => 'Słuchawki bezprzewodowe Kestrel Audio Aero, czarny',
            ], color: 'black', material: 'plastic', priceCents: 9999, stock: 10, sales: 500),
            'pulse' => self::product('NOR-0000002', $nordvik, $headphones, [
                'en' => 'Nordvik Pulse Noise Cancelling Headphones, White',
                'de' => 'Nordvik Pulse Kopfhörer mit Geräuschunterdrückung, Weiß',
                'pl' => 'Słuchawki z redukcją szumów Nordvik Pulse, biały',
            ], color: 'white', material: 'aluminium', priceCents: 24999, stock: 0, sales: 900),
            'echo' => self::product('NOR-0000003', $nordvik, $headphones, [
                'en' => 'Nordvik Echo Gaming Headset, Black',
                'de' => 'Nordvik Echo Gaming-Headset, Schwarz',
                'pl' => 'Zestaw słuchawkowy dla graczy Nordvik Echo, czarny',
            ], color: 'black', material: 'plastic', priceCents: 5999, stock: 5, sales: 50),
            'trail' => self::product('ALT-0000004', $altura, $running, [
                'en' => 'Altura Terra Trail Running Shoes, Blue',
                'de' => 'Altura Terra Traillaufschuhe, Blau',
                'pl' => 'Buty do biegania w terenie Altura Terra, niebieski',
            ], color: 'blue', material: 'mesh', priceCents: 12999, stock: 3, sales: 120),
            'road' => self::product('ALT-0000005', $altura, $running, [
                'en' => 'Altura Vista Road Running Shoes, Black',
                'de' => 'Altura Vista Straßenlaufschuhe, Schwarz',
                'pl' => 'Buty do biegania po asfalcie Altura Vista, czarny',
            ], color: 'black', material: 'mesh', priceCents: 8999, stock: 7, sales: 300),
            'sofa' => self::product('NOR-0000006', $nordvik, $sofas, [
                'en' => 'Nordvik Halo Corner Sofa, Grey',
                'de' => 'Nordvik Halo Ecksofa, Grau',
                'pl' => 'Narożnik Nordvik Halo, szary',
            ], color: 'grey', material: 'fabric', priceCents: 129999, stock: 1, sales: 40),
        ];
    }

    private static function brand(string $slug, string $name): BrandRecord
    {
        return BrandRecord::query()->create(['slug' => $slug, 'name' => $name]);
    }

    /**
     * @param array<string, string> $name
     */
    private static function category(string $slug, array $name, ?CategoryRecord $parent = null): CategoryRecord
    {
        return CategoryRecord::query()->create(['slug' => $slug, 'name' => $name, 'parent_id' => $parent?->id]);
    }

    /**
     * @param array<string, string> $name
     */
    private static function product(
        string $sku,
        BrandRecord $brand,
        CategoryRecord $category,
        array $name,
        string $color,
        string $material,
        int $priceCents,
        int $stock,
        int $sales,
    ): ProductRecord {
        return ProductRecord::query()->create([
            'sku' => $sku,
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => $name,
            'description' => ['en' => 'Built to last.', 'de' => 'Langlebig gebaut.', 'pl' => 'Solidne wykonanie.'],
            'specs' => ['color' => $color, 'material' => $material],
            'price_cents' => $priceCents,
            'stock' => $stock,
            'rating' => 4.2,
            'review_count' => 10,
            'sales_count' => $sales,
        ]);
    }
}
