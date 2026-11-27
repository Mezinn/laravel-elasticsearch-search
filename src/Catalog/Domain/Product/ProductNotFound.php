<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use DomainException;

final class ProductNotFound extends DomainException
{
    public static function withId(ProductId $id): self
    {
        return new self(sprintf('Product %d does not exist.', $id->value()));
    }
}
