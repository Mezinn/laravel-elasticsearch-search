<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

use UnexpectedValueException;

final class UnexpectedPayload extends UnexpectedValueException
{
    public static function missing(string $key): self
    {
        return new self(sprintf('Expected key "%s" in the payload.', $key));
    }

    public static function type(string $key, string $expected, mixed $actual): self
    {
        return new self(sprintf('Expected "%s" to be %s, got %s.', $key, $expected, get_debug_type($actual)));
    }
}
