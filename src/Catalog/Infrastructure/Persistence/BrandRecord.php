<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 */
final class BrandRecord extends Model
{
    protected $table = 'brands';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $guarded = [];
}
