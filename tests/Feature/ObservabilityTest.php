<?php

namespace Tests\Feature;

use App\Services\HealthProbe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ObservabilityTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();
        $this->root = sys_get_temp_dir().'/sfm-tests-'.Str::uuid();
        app()->useStoragePath($this->root);
        File::ensureDirectoryExists(storage_path('app/sfm-private'), 0700);
        File::ensureDirectoryExists(storage_path('logs'), 0700);
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            File::deleteDirectory($this->root);
        }
        parent::tearDown();
    }

    private function lastRecord(): array
    {
        $paths = glob(storage_path('logs/sfm-http-*.log'));
        $this->assertNotEmpty($paths);
        $lines = file(end($paths), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return json_decode(end($lines), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_health_is_stateless_and_leaves_no_probe(): void
    {
        $this->assertDatabaseCount('audit_logs', 0);
        $r = $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok'])
            ->assertHeaderMissing('Set-Cookie')->assertHeader('X-Request-ID');
        $this->assertTrue(Str::isUuid($r->headers->get('X-Request-ID')));
        $this->assertSame(['.', '..'], scandir(storage_path('app/sfm-private')));
        $this->assertDatabaseCount('audit_logs', 0);
        $log = $this->lastRecord();
        $this->assertSame($r->headers->get('X-Request-ID'), $log['context']['request_id']);
        $this->assertSame(['database' => true, 'storage' => true], $log['context']['checks']);
        $this->assertSame('INFO', $log['level_name']);
        $this->assertGreaterThanOrEqual(0, $log['context']['ms']);
    }

    public function test_database_failure_without_session_dependency(): void
    {
        config(['database.connections.missing-test-connection' => ['driver' => 'sqlite', 'database' => $this->root.'/absent.sqlite'], 'database.default' => 'missing-test-connection', 'session.driver' => 'database']);
        $this->getJson('/health')->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
        $log = $this->lastRecord();
        $this->assertSame(['database' => false, 'storage' => true], $log['context']['checks']);
        $this->assertSame('ERROR', $log['level_name']);
        $this->assertStringNotContainsString('missing-test-connection', json_encode($log));
    }

    public function test_missing_storage_and_io_error_are_reported(): void
    {
        rmdir(storage_path('app/sfm-private'));
        $this->getJson('/health')->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
        $this->assertSame(['database' => true, 'storage' => false], $this->lastRecord()['context']['checks']);
        $this->app->instance(HealthProbe::class, new class extends HealthProbe {
            protected function storage(): bool
            {
                throw new \RuntimeException('ruta privada');
            }
        });
        $this->getJson('/health')->assertStatus(503)->assertDontSee('ruta privada');
    }

    public function test_request_ids_are_unique_and_technical_logs_omit_input(): void
    {
        $first = $this->getJson('/health')->headers->get('X-Request-ID');
        $r = $this->withHeaders(['X-Request-ID' => 'dato-privado', 'Authorization' => 'Bearer dato-privado'])
            ->postJson('/login?q=dato-privado', ['email' => 'dato-privado@example.test', 'password' => 'dato-privado'])
            ->assertUnauthorized();
        $log = $this->lastRecord();
        $this->assertSame('WARNING', $log['level_name']);
        $this->assertSame(401, $log['context']['status']);
        $this->assertNotSame($first, $log['context']['request_id']);
        $this->assertSame($r->headers->get('X-Request-ID'), $log['context']['request_id']);
        $this->assertSame(DB::table('audit_logs')->value('request_id'), $log['context']['request_id']);
        $this->assertStringNotContainsString('dato-privado', json_encode($log));
    }
}
