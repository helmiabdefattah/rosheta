<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The two databases have separate users, and neither can see the other's tables. */
class DemoSyncStructureTest extends TestCase
{
    private const DEMO = 'rosheta_testing_demo';

    private array $original;

    protected function setUp(): void
    {
        parent::setUp();

        $this->original = config('database.connections.mysql');
        config(['database.connections.admin' => $this->original]);
        $main = $this->original['database'];

        $this->dropAll();
        DB::connection('admin')->statement('CREATE DATABASE '.self::DEMO.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        foreach (['mysql' => ['t_site', $main], 'demo' => ['t_demo', self::DEMO]] as $connection => [$user, $database]) {
            $password = bin2hex(random_bytes(12));
            DB::connection('admin')->statement("CREATE USER '{$user}'@'%' IDENTIFIED BY '{$password}'");
            DB::connection('admin')->statement("GRANT ALL ON `{$database}`.* TO '{$user}'@'%'");
            config(["database.connections.{$connection}" => ['database' => $database, 'username' => $user, 'password' => $password] + $this->original]);
            DB::purge($connection);
        }

        config(['demo.connection' => 'demo']);
    }

    protected function tearDown(): void
    {
        config(['database.connections.mysql' => $this->original]);
        DB::purge('mysql');
        DB::purge('demo');
        $this->dropAll();
        DB::purge('admin');

        parent::tearDown();
    }

    private function dropAll(): void
    {
        DB::connection('admin')->statement('DROP DATABASE IF EXISTS '.self::DEMO);
        DB::connection('admin')->statement("DROP USER IF EXISTS 't_site'@'%', 't_demo'@'%'");
    }

    public function test_it_builds_and_repairs_the_demo_database_without_shared_rights(): void
    {
        $this->artisan('demo:sync-structure', ['--apply' => true])->assertSuccessful();
        $this->assertTrue(Schema::connection('demo')->hasTable('clinics'));
        $this->assertFalse(Schema::connection('demo')->hasTable('demo_sessions'));

        $column = last(Schema::connection('mysql')->getColumnListing('clinics'));
        DB::connection('demo')->statement("ALTER TABLE clinics DROP COLUMN `{$column}`");

        $this->artisan('demo:sync-structure', ['--apply' => true])->assertSuccessful();
        $this->assertTrue(Schema::connection('demo')->hasColumn('clinics', $column));

        $this->artisan('demo:sync-structure')
            ->expectsOutputToContain('already matches production')
            ->assertSuccessful();
    }
}
