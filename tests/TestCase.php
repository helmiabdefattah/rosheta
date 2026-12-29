<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests write and roll back data: never let them touch a real database.
        $database = DB::connection()->getDatabaseName();
        if (! str_ends_with((string) $database, '_testing')) {
            $this->fail("Refusing to run tests against database [{$database}]; expected a *_testing database (see tests/README.md).");
        }
    }
}
