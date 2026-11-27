<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $sku
 * @property int $brand_id
 * @property int $category_id
 * @property array<string, string> $name
 * @property array<string, string> $description
 * @property array<string, string> $specs
 * @property int $price_cents
 * @property int $stock
 * @property float|null $rating
 * @property int $review_count
 * @property int $sales_count
 */
final class ProductRecord extends Model
{
    protected $table = 'products';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $guarded = [];

    /** @var array<string, string> */
    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'specs' => 'array',
        'brand_id' => 'integer',
        'category_id' => 'integer',
        'price_cents' => 'integer',
        'stock' => 'integer',
        'rating' => 'float',
        'review_count' => 'integer',
        'sales_count' => 'integer',
    ];
}
