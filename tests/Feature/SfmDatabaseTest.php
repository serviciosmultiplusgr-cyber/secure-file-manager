<?php

namespace Tests\Feature;

use Database\Seeders\SfmDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SfmDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();
        $secret = Str::random(28);
        putenv('SFM_DEMO_PASSWORD='.$secret);
        try {
            $this->seed(SfmDemoSeeder::class);
            $this->assertTrue(Hash::check($secret, DB::table('users')->value('password')));
        } finally {
            putenv('SFM_DEMO_PASSWORD');
        }
    }

    private function blocked(callable $write): void
    {
        try {
            $write();
            $this->fail('Se esperaba rechazo por restricción de integridad');
        } catch (QueryException $e) {
            $this->assertSame('23000', (string) $e->getCode());
        }
    }

    public function test_roles_and_areas(): void
    {
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('areas', 2);
        $this->assertDatabaseCount('area_manager', 1);
        $this->blocked(fn () => DB::table('users')->where('id', 1)->update(['area_id' => null]));
        $this->blocked(fn () => DB::table('users')->where('id', 5)->update(['area_id' => 1]));
        $this->blocked(fn () => DB::table('area_manager')->insert(['user_id' => 1, 'area_id' => 1]));
        $this->blocked(fn () => DB::table('area_manager')->insert(['user_id' => 4, 'area_id' => 1]));
        DB::table('area_manager')->insert(['user_id' => 4, 'area_id' => 2]);
        $this->assertDatabaseCount('area_manager', 2);
    }

    public function test_historical_area_and_deletion(): void
    {
        $id = (string) Str::uuid();
        DB::table('documents')->insert(['id' => $id, 'user_id' => 1, 'area_id' => 1, 'owner_role_id' => 1,
            'original_name' => 'demo.txt', 'stored_name' => (string) Str::uuid(), 'size' => 20971520, 'mime_type' => 'text/plain']);
        DB::table('users')->where('id', 1)->update(['area_id' => 2]);
        $this->assertDatabaseHas('documents', ['id' => $id, 'area_id' => 1]);
        $this->blocked(fn () => DB::table('documents')->update(['size' => 20971521]));
        $this->blocked(fn () => DB::table('documents')->update(['deleted_at' => now()]));
        DB::table('documents')->update(['deleted_at' => now(), 'deleted_by' => 4]);
        $this->assertDatabaseHas('documents', ['id' => $id, 'deleted_by' => 4]);
    }

    public function test_audit_is_append_only(): void
    {
        DB::table('audit_logs')->insert(['user_id' => 1, 'user_snapshot' => 'Ana Demo', 'action' => 'login',
            'created_at' => now(), 'request_id' => (string) Str::uuid(), 'ip_address' => '192.0.2.1']);
        DB::table('users')->where('id', 1)->update(['name' => 'Cambio']);
        $this->blocked(fn () => DB::table('audit_logs')->update(['action' => 'logout']));
        $this->blocked(fn () => DB::table('audit_logs')->delete());
        $this->assertDatabaseHas('audit_logs', ['user_snapshot' => 'Ana Demo', 'action' => 'login']);
    }
}
