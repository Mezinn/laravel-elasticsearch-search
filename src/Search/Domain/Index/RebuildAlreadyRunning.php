<?php

declare(strict_types=1);

namespace App\Search\Domain\Index;

use DomainException;

final class RebuildAlreadyRunning extends DomainException {}
