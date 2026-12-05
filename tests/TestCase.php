<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\UsesIsolatedStoragePath;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        $uses = parent::setUpTraits();

        if (isset($uses[UsesIsolatedStoragePath::class])) {
            $this->setUpIsolatedStoragePath();
        }

        return $uses;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (
            config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:'
            && ! Schema::hasTable('migrations')
        ) {
            $this->artisan('migrate');
        }
    }
}
