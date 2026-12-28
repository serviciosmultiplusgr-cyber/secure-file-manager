<?php

namespace Tests\Feature;

use App\Services\SessionAccess;
use Database\Seeders\SfmDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SfmAuthenticationTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();
        $this->password = Str::random(26);
        putenv('SFM_DEMO_PASSWORD='.$this->password);
        try {
            $this->seed(SfmDemoSeeder::class);
        } finally {
            putenv('SFM_DEMO_PASSWORD');
        }
    }

    private function enter(string $name): void
    {
        $this->postJson('/login', ['email' => $name.'@example.test', 'password' => $this->password])->assertOk();
    }

    public function test_login_and_logout_for_five_profiles(): void
    {
        foreach (['ana' => 'Operaciones', 'leo' => 'Finanzas', 'julia' => 'Operaciones', 'mario' => 'Operaciones', 'admin' => 'Todas las áreas'] as $name => $area) {
            $this->enter($name);
            $this->getJson('/panel')->assertOk()->assertJsonPath('scope', $area)->assertJsonMissingPath('password');
            $this->postJson('/logout')->assertNoContent();
            $this->getJson('/panel')->assertUnauthorized();
        }
        $this->assertSame(5, DB::table('audit_logs')->where('action', 'login')->count());
        $this->assertSame(5, DB::table('audit_logs')->where('action', 'logout')->count());
    }

    public function test_throttling_and_expiration(): void
    {
        $data = ['email' => 'ana@example.test', 'password' => 'incorrecta'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $data)->assertUnauthorized();
        }
        $this->postJson('/login', $data)->assertStatus(429)->assertHeader('Retry-After');
        $this->assertSame(6, DB::table('audit_logs')->where('action', 'login_failed')->count());
        $this->travel(61)->seconds();
        $this->enter('ana');
    }

    public function test_deactivation_and_reactivation_do_not_restore_session(): void
    {
        $this->enter('ana');
        SessionAccess::deactivate(1);
        DB::table('users')->where('id', 1)->update(['active' => 1]);
        $this->getJson('/panel')->assertUnauthorized();
        $this->enter('ana');
        DB::table('users')->where('id', 1)->update(['active' => 0]);
        $this->getJson('/panel')->assertUnauthorized();
        $this->postJson('/login', ['email' => 'ana@example.test', 'password' => $this->password])->assertUnauthorized();
    }

    public function test_scope_is_reloaded(): void
    {
        $this->enter('mario');
        DB::table('area_manager')->where('user_id', 4)->update(['area_id' => 2]);
        $this->getJson('/panel')->assertJsonPath('scope', 'Finanzas');
        DB::table('area_manager')->where('user_id', 4)->delete();
        DB::table('users')->where('id', 4)->update(['role_id' => 2, 'area_id' => 1]);
        $this->getJson('/panel')->assertJsonPath('role', 'Jefe de área')->assertJsonPath('scope', 'Operaciones');
    }

    public function test_headers_and_snapshot(): void
    {
        $this->get('/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Content-Security-Policy');
        $this->get('/panel')->assertRedirect('/login');
        $response = $this->postJson('/login', ['email' => 'otra@example.test', 'password' => $this->password]);
        $response->assertUnauthorized()->assertHeader('X-Request-ID');
        $this->assertDatabaseHas('audit_logs', ['user_snapshot' => 'otra@example.test', 'user_id' => null,
            'action' => 'login_failed', 'request_id' => $response->headers->get('X-Request-ID')]);
    }
}
