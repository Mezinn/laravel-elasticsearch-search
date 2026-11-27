<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Something that happened in a domain. Payloads are scalars so other contexts can consume
 * events without depending on the publisher's value objects.
 */
interface DomainEvent {}
