<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

enum FacetName: string
{
    case Department = 'department';
    case Category = 'category';
    case Brand = 'brand';
    case Color = 'color';
    case Material = 'material';
    case Price = 'price';
}
