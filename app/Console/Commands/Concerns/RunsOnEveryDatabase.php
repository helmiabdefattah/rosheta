<?php

namespace App\Console\Commands\Concerns;

/**
 * Runs a scheduled job against production and, when the demo sandbox is on,
 * against the demo database too — the same way StartDemoSession points a demo
 * request at it (by switching database.default), so models, relations and the
 * database notification channel all follow. Without this, anything a demo
 * doctor schedules would never go out.
 */
trait RunsOnEveryDatabase
{
    /** @param  callable(string): void  $job */
    protected function onEveryDatabase(callable $job): void
    {
        $original = config('database.default');
        $connections = [$original];

        $demo = config('demo.connection');
        if (config('demo.enabled') && $demo && $demo !== $original && config("database.connections.{$demo}.database")) {
            $connections[] = $demo;
        }

        try {
            foreach ($connections as $connection) {
                config(['database.default' => $connection]);
                $job($connection);
            }
        } finally {
            config(['database.default' => $original]);
        }
    }
}
