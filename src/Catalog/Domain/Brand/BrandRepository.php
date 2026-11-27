<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Brand;

use App\Shared\Domain\Slug;

interface BrandRepository
{
    /**
     * @throws BrandNotFound
     */
    public function getBySlug(Slug $slug): Brand;

    public function save(Brand $brand): void;
}
