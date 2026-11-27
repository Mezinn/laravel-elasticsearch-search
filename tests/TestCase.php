<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // RefreshDatabase wipes whatever it points at; never let that be a real database.
        if (Env::get('DB_CONNECTION') !== 'sqlite') {
            throw new RuntimeException('Tests must run on in-memory SQLite (see phpunit.xml).');
        }

        parent::setUp();
    }
}
