<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use Closure;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Runs a use case from a console command and turns domain errors into a clean failure.
 *
 * @phpstan-require-extends Command
 */
trait HandlesDomainErrors
{
    /**
     * @param Closure(): string $useCase returns the success message
     */
    private function attempt(Closure $useCase): int
    {
        try {
            $this->components->info($useCase());

            return self::SUCCESS;
        } catch (DomainException|InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function stringArgument(string $name): string
    {
        $value = $this->argument($name);

        if (is_int($value)) {
            return (string) $value;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Argument "%s" is required.', $name));
        }

        return $value;
    }

    private function integerArgument(string $name): int
    {
        $value = filter_var($this->stringArgument($name), FILTER_VALIDATE_INT);

        if ($value === false) {
            throw new InvalidArgumentException(sprintf('Argument "%s" must be a whole number.', $name));
        }

        return $value;
    }

    private function numberArgument(string $name): float
    {
        $value = filter_var($this->stringArgument($name), FILTER_VALIDATE_FLOAT);

        if ($value === false) {
            throw new InvalidArgumentException(sprintf('Argument "%s" must be a number.', $name));
        }

        return $value;
    }
}
