<?php

namespace Tests\Feature;

use Database\Seeders\SfmDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdministrationTest extends TestCase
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

    private function account(int $role = 1, array $areas = [1]): array
    {
        return ['name' => 'Nora Demo', 'email' => 'nora@example.test', 'role_id' => $role,
            'active' => 1, 'areas' => $areas, 'password' => $this->password, 'password_confirmation' => $this->password];
    }

    public function test_admin_pages_and_self_protection(): void
    {
        $this->loginAs('admin');
        $this->get('/panel')->assertSee('/admin');
        foreach (['', '/usuarios/nuevo', '/usuarios/4', '/usuarios/5', '/areas/nueva', '/areas/1'] as $url) {
            $this->get('/admin'.$url)->assertOk();
        }
        $this->get('/admin?area=1')->assertSee('Mario Demo')->assertDontSee('Leo Demo');
        $this->putJson('/admin/usuarios/5', $this->account())->assertUnprocessable();
        $this->putJson('/admin/usuarios/5', ['active' => 0] + $this->account(4, []))->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => 5, 'active' => 1, 'role_id' => 4]);
    }

    public function test_no_other_role_can_read_or_write(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        foreach (['ana','leo','julia','mario'] as $name) {
            $this->loginAs($name);
            $this->get('/panel')->assertDontSee('/admin');
            $this->get('/admin')->assertForbidden();
            $this->getJson('/admin/usuarios/5')->assertForbidden();
            $this->postJson('/admin/usuarios', $this->account(4, []))->assertForbidden();
            $this->putJson('/admin/areas/1', ['name' => 'Otro', 'active' => 0])->assertForbidden();
            $this->postJson('/logout')->assertNoContent();
        }
        $this->assertDatabaseCount('users', 5);
    }

    public function test_membership_validation_and_reassignment(): void
    {
        $this->loginAs('admin');
        foreach ([[1, []], [2, [1,2]], [3, []], [4, [1]], [3, [99]], [3,[1,1]]] as [$role, $areas]) {
            $this->postJson('/admin/usuarios', $this->account($role, $areas))->assertUnprocessable();
        }
        $id = $this->postJson('/admin/usuarios', $this->account(3, [1, 2]))->assertCreated()->json('id');
        $this->assertDatabaseCount('area_manager', 3);
        $this->assertDatabaseHas('area_manager', ['area_id' => 1, 'user_id' => $id]);
        $this->assertDatabaseHas('area_manager', ['area_id' => 2, 'user_id' => $id]);
        $this->postJson('/admin/usuarios', $this->account())->assertUnprocessable();
        $data = $this->account(2, [2]);
        unset($data['password'], $data['password_confirmation']);
        $this->putJson('/admin/usuarios/'.$id, $data)->assertOk();
        $this->assertDatabaseCount('area_manager', 1);
        $this->assertDatabaseHas('users', ['id' => $id, 'role_id' => 2, 'area_id' => 2, 'session_version' => 1]);
        $this->get('/historial?q=nora')->assertOk()->assertSee('Usuario creado')->assertSee('Usuario editado')->assertDontSee($this->password);
    }

    public function test_area_lifecycle_and_restrictions(): void
    {
        $this->loginAs('admin');
        $this->putJson('/admin/areas/1', ['name' => 'Operaciones', 'active' => 0])->assertUnprocessable();
        $new = ['name' => 'Bodega Demo', 'active' => 1];
        $id = $this->postJson('/admin/areas', $new)->assertCreated()->json('id');
        $this->postJson('/admin/areas', $new)->assertUnprocessable();
        $this->putJson('/admin/areas/'.$id, ['name' => 'Bodega', 'active' => 0])->assertOk();
        $this->postJson('/admin/usuarios', $this->account(1, [$id]))->assertUnprocessable();
        $this->putJson('/admin/areas/'.$id, $new)->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'area_enabled']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'area_disabled']);
        $this->assertDatabaseHas('areas', ['id' => $id, 'active' => 1]);
    }

    public function test_password_reset_and_deactivation_revoke_sessions(): void
    {
        $this->loginAs('admin');
        $data = $this->account();
        $id = $this->postJson('/admin/usuarios', $data)->assertCreated()->json('id');
        DB::table('sessions')->insert(['id' => 'demo', 'user_id' => $id, 'payload' => 'demo', 'last_activity' => time()]);
        $data['password'] = $data['password_confirmation'] = Str::random(25);
        $this->putJson('/admin/usuarios/'.$id, $data)->assertOk();
        $this->assertDatabaseMissing('sessions', ['id' => 'demo']);
        $this->assertDatabaseHas('users', ['id' => $id, 'session_version' => 2]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($data['password'], DB::table('users')->where('id', $id)->value('password')));
        unset($data['password'], $data['password_confirmation']);
        $this->putJson('/admin/usuarios/'.$id, ['active' => 0] + $data)->assertOk();
        $this->assertDatabaseHas('users', ['id' => $id, 'active' => 0, 'session_version' => 3]);
        $this->putJson('/admin/usuarios/'.$id, $data)->assertOk();
        foreach (['user_disabled', 'user_enabled', 'password_reset'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'user_id' => 5]);
        }
    }
}
