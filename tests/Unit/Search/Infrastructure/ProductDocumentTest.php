<?php

declare(strict_types=1);

use App\Search\Infrastructure\Catalog\ProductSnapshot;
use App\Search\Infrastructure\Elasticsearch\ProductDocument;

it('turns a snapshot into a document', function (): void {
    $document = ProductDocument::from(new ProductSnapshot(
        id: 7,
        sku: 'KES-0000007',
        name: ['en' => 'Aero Headphones', 'de' => 'Aero Kopfhörer', 'pl' => 'Słuchawki Aero', 'fr' => 'Casque Aero'],
        description: ['en' => 'Light.', 'de' => 'Leicht.', 'pl' => 'Lekkie.'],
        brandSlug: 'kestrel-audio',
        brandName: 'Kestrel Audio',
        categorySlug: 'headphones',
        categoryName: ['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki'],
        departmentSlug: 'electronics',
        color: 'black',
        material: 'plastic',
        priceCents: 9999,
        stock: 0,
        rating: 4.5,
        reviewCount: 12,
        salesCount: 80,
        createdAt: '2026-01-02T03:04:05+00:00',
        version: 1,
    ));

    expect($document)->toMatchArray([
        'id' => 7,
        'price' => 99.99,
        'in_stock' => false,
        'brand' => ['slug' => 'kestrel-audio', 'name' => 'Kestrel Audio'],
        'category' => ['slug' => 'headphones', 'department' => 'electronics', 'name' => ['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki']],
    ])->and($document['name'])->not->toHaveKey('fr');
});
