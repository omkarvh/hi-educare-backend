<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Dev-database wipe guard.
     *
     * Many suites (Timetable, HR, Academic, …) putenv() the dev MySQL
     * connection in their setUp() and run inside DatabaseTransactions.
     * putenv() leaks process-wide, so in a full `php artisan test` run a
     * later RefreshDatabase test would boot on the LEAKED MySQL connection
     * and its migrate:fresh would WIPE THE DEV DATABASE (happened
     * 2026-07-12; restored from the Backup Center dump).
     *
     * Two independent layers of protection:
     *  1. setUp(): a RefreshDatabase test whose effective connection is not
     *     sqlite is skipped BEFORE the trait can run migrate:fresh.
     *  2. tearDown(): the DB env vars are reset to the phpunit.xml sqlite
     *     defaults after every test, so a MySQL override never outlives the
     *     test that set it (those suites re-putenv in their own setUp()).
     */
    protected function setUp(): void
    {
        $usesRefreshDatabase = in_array(
            RefreshDatabase::class,
            class_uses_recursive(static::class),
            true
        );

        $connection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? 'sqlite');

        if ($usesRefreshDatabase && $connection !== 'sqlite') {
            $this->markTestSkipped(
                "RefreshDatabase would run migrate:fresh on the '{$connection}' connection — "
                . 'refusing, to protect the dev database. Run this test on the sqlite test connection.'
            );
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
