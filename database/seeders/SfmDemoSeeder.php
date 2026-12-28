<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SfmDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'staging'])) {
            throw new RuntimeException('Datos ficticios permitidos solo en desarrollo y pruebas.');
        }
        $secret = getenv('SFM_DEMO_PASSWORD');
        if (! is_string($secret) || strlen($secret) < 14 || strlen($secret) > 72 || trim($secret) !== $secret) {
            throw new RuntimeException('Defina SFM_DEMO_PASSWORD de 14 a 72 bytes sin espacios externos.');
        }
        DB::transaction(function () use ($secret) {
            if (DB::table('users')->exists() || DB::table('areas')->exists()) {
                throw new RuntimeException('La demo requiere áreas y usuarios vacíos. No se reemplazaron datos.');
            }
            $now = now();
            $areas = [];
            foreach (['Operaciones', 'Finanzas'] as $name) {
                $areas[] = DB::table('areas')->insertGetId(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }
            $roles = DB::table('roles')->pluck('id', 'slug');
            foreach ([
                ['ana', 'usuario', $areas[0]],
                ['leo', 'usuario', $areas[1]],
                ['julia', 'jefe', $areas[0]],
                ['mario', 'gerente', null],
                ['admin', 'admin', null],
            ] as [$login,$role,$areaId]) {
                $id = DB::table('users')->insertGetId([
                    'name' => ucfirst($login).' Demo', 'email' => $login.'@example.test',
                    'password' => Hash::make($secret), 'role_id' => $roles[$role], 'area_id' => $areaId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                if ($role === 'gerente') {
                    DB::table('area_manager')->insert(['user_id' => $id, 'area_id' => $areas[0]]);
                }
            }
        });
    }
}
