<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $slug
 * @property array<string, string> $name
 */
final class CategoryRecord extends Model
{
    protected $table = 'categories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $guarded = [];

    /** @var array<string, string> */
    protected $casts = ['name' => 'array'];
}
