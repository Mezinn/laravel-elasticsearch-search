<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

enum MatchMode
{
    /** Words must match as typed (after stemming, synonyms and decompounding). */
    case Exact;

    /** Words may also match with a typo or two. */
    case Fuzzy;
}
