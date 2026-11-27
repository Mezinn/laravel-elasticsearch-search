<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

enum Sort: string
{
    case Relevance = 'relevance';
    case PriceAscending = 'price_asc';
    case PriceDescending = 'price_desc';
    case Newest = 'newest';
    case TopRated = 'rating';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $sort): string => $sort->value, self::cases());
    }
}
