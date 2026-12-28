<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists()) {
            throw new RuntimeException('SFM requiere users vacía antes de incorporar los roles.');
        }
        Schema::create('roles', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('slug', 32)->unique();
            $table->string('name', 80);
            $table->unsignedTinyInteger('hierarchy_level');
        });
        // Identificadores funcionales estables, también usados en restricciones de integridad.
        DB::table('roles')->insert([
            ['id' => 1, 'slug' => 'usuario', 'name' => 'Usuario estándar', 'hierarchy_level' => 10],
            ['id' => 2, 'slug' => 'jefe', 'name' => 'Jefe de área', 'hierarchy_level' => 20],
            ['id' => 3, 'slug' => 'gerente', 'name' => 'Gerente', 'hierarchy_level' => 30],
            ['id' => 4, 'slug' => 'admin', 'name' => 'Administrador', 'hierarchy_level' => 40],
        ]);
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
        Schema::dropIfExists('roles');
    }
};
