<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Brand;

use App\Shared\Domain\Slug;
use DomainException;

final class BrandNotFound extends DomainException
{
    public static function withSlug(Slug $slug): self
    {
        return new self(sprintf('Brand "%s" does not exist.', $slug->value()));
    }
}
