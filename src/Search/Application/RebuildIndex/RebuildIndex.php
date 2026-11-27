<?php

declare(strict_types=1);

namespace App\Search\Application\RebuildIndex;

use Closure;

final readonly class RebuildIndex
{
    /**
     * @param (Closure(int): void)|null $progress
     */
    public function __construct(public ?Closure $progress = null) {}
}
