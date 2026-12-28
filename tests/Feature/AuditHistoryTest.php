<?php

namespace Tests\Feature;

use Database\Seeders\SfmDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditHistoryTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();
        $this->password = Str::random(25);
        putenv('SFM_DEMO_PASSWORD='.$this->password);
        try {
            $this->seed(SfmDemoSeeder::class);
        } finally {
            putenv('SFM_DEMO_PASSWORD');
        }
    }

    private function loginAs(string $name): void
    {
        $this->postJson('/login', ['email' => $name.'@example.test', 'password' => $this->password])->assertOk();
    }

    private function event(string $name, string $role, ?int $area, int $id, string $time = '2026-04-03 12:00:00'): void
    {
        DB::table('audit_logs')->insert([
            'created_at' => $time, 'action' => 'download', 'user_snapshot' => $name, 'role_snapshot' => $role,
            'area_id' => $area, 'user_id' => $id, 'file_snapshot' => $name.'_demo.txt',
            'request_id' => (string) Str::uuid(), 'ip_address' => '192.0.2.1',
        ]);
    }

    public function test_direct_access_and_navigation(): void
    {
        $this->get('/historial')->assertRedirect('/login');
        $this->getJson('/historial')->assertUnauthorized();
        foreach (['ana', 'leo', 'julia'] as $name) {
            $this->loginAs($name);
            $this->get('/panel')->assertDontSee('/historial');
            $this->get('/archivos')->assertDontSee('/historial');
            $this->get('/historial')->assertForbidden();
            $this->getJson('/historial?area_id=1')->assertForbidden();
            $this->postJson('/logout')->assertNoContent();
        }
    }

    public function test_scope_and_totals_change_on_next_request(): void
    {
        $this->event('Ana', 'usuario', 1, 1);
        $this->event('Leo', 'usuario', 2, 2);
        $this->event('Julia', 'jefe', 1, 3);
        $this->event('Otro', 'gerente', 1, 15);
        $this->event('Admin', 'admin', 1, 5);
        $this->loginAs('mario');
        $this->get('/panel')->assertSee('/historial');
        $this->get('/historial')->assertOk()->assertSee('Ana_demo')->assertSee('Julia_demo')
            ->assertDontSee('Otro_demo')->assertDontSee('Admin_demo')->assertDontSee('Leo_demo');
        $this->getJson('/historial?area_id=2')->assertJsonPath('counts.Eventos', 3)->assertJsonPath('counts.Descargas', 2);
        $this->getJson('/historial?q=Leo_demo')->assertJsonPath('events.total', 0);
        DB::table('area_manager')->where('user_id', 4)->update(['area_id' => 2]);
        $this->getJson('/historial')->assertJsonPath('events.total', 2)->assertDontSee('Ana_demo')->assertSee('Leo_demo');
        DB::table('areas')->where('id', 2)->update(['active' => false]);
        $this->getJson('/historial')->assertJsonPath('events.total', 1)->assertJsonPath('events.data.0.action', 'login');
        DB::table('area_manager')->where('user_id', 4)->delete();
        DB::table('users')->where('id', 4)->update(['role_id' => 2, 'area_id' => 1]);
        $this->get('/historial')->assertForbidden();
    }

    public function test_administrator_pagination_search_and_read_only(): void
    {
        $this->loginAs('admin');
        for ($i = 0; $i < 16; $i++) {
            $this->event("Caso$i", 'gerente', null, 4);
        }
        $this->get('/archivos')->assertSee('/historial');
        $this->get('/historial?action=download')->assertOk()->assertSee('Siguiente')->assertSee('action=download');
        $this->getJson('/historial?action=download&page=2')->assertJsonCount(1, 'events.data')->assertJsonPath('counts.Eventos', 16);
        $this->getJson('/historial?q=Caso1_demo')->assertJsonPath('events.total', 1);
        $this->getJson('/historial?q=%25')->assertJsonPath('events.total', 0);
        $this->getJson('/historial?action=inv')->assertUnprocessable();
        $this->getJson('/historial?from=2026-04-02&to=2026-04-01')->assertUnprocessable();
        $this->get('/historial?from=error')->assertRedirect('/historial');
        $this->deleteJson('/historial')->assertStatus(405);
        $this->putJson('/historial')->assertStatus(405);
        $this->assertDatabaseCount('audit_logs', 17);
    }

    public function test_local_calendar_and_snapshots(): void
    {
        $this->loginAs('admin');
        $this->event('Anterior', 'usuario', 1, 1, '2026-04-03 05:59:59.999999');
        $this->event('Inicio', 'usuario', 1, 1, '2026-04-03 06:00:00.000000');
        $this->event('Fin', 'usuario', 1, 1, '2026-04-04 05:59:59.999999');
        $this->event('Siguiente', 'usuario', 1, 1, '2026-04-04 06:00:00.000000');
        DB::table('users')->where('id', 1)->update(['name' => 'Nuevo']);
        $this->getJson('/historial?action=download&from=2026-04-03&to=2026-04-03')
            ->assertOk()->assertJsonPath('events.total', 2)->assertJsonPath('events.data.0.local_time', '03/04/2026 23:59:59')
            ->assertJsonPath('events.data.1.user_snapshot', 'Inicio')->assertDontSee('Nuevo');
    }
}
