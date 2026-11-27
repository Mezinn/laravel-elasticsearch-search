<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Brand;

use App\Catalog\Domain\Event\BrandRenamed;
use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\RecordsEvents;
use App\Shared\Domain\Slug;

final class Brand implements AggregateRoot
{
    use RecordsEvents;

    /**
     * @param non-empty-string $name
     */
    private function __construct(
        private readonly BrandId $id,
        private readonly Slug $slug,
        private string $name,
    ) {}

    public static function reconstitute(BrandId $id, Slug $slug, string $name): self
    {
        return new self($id, $slug, self::validName($name));
    }

    /**
     * The slug stays: it's what URLs and facet filters refer to.
     */
    public function rename(string $name): void
    {
        $name = self::validName($name);

        if ($name === $this->name) {
            return;
        }

        $this->name = $name;
        $this->record(new BrandRenamed($this->id->value(), $name));
    }

    public function id(): BrandId
    {
        return $this->id;
    }

    public function slug(): Slug
    {
        return $this->slug;
    }

    /**
     * @return non-empty-string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return non-empty-string
     */
    private static function validName(string $name): string
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidValue('Brand name must be 1 to 100 characters.');
        }

        return $name;
    }
}
