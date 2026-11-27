<?php

declare(strict_types=1);

namespace App\Catalog\Application\RenameBrand;

use App\Catalog\Domain\Brand\BrandRepository;
use App\Shared\Application\EventBus;
use App\Shared\Domain\Slug;

final readonly class RenameBrandHandler
{
    public function __construct(
        private BrandRepository $brands,
        private EventBus $events,
    ) {}

    public function __invoke(RenameBrand $command): void
    {
        $brand = $this->brands->getBySlug(Slug::fromString($command->slug));

        $brand->rename($command->name);

        $this->brands->save($brand);
        $this->events->publish(...$brand->pullEvents());
    }
}
