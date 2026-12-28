<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('role_id');
            $table->foreign('role_id')->references('id')->on('roles');
            $table->foreignId('area_id')->nullable()->constrained('areas');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('session_version')->default(1);
            $table->unique(['id', 'role_id'], 'sfm_user_role');
            $table->index(['area_id', 'role_id', 'active'], 'sfm_user_scope');
        });

        Schema::create('area_manager', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->foreignId('area_id')->constrained('areas');
            $table->unsignedTinyInteger('role_id')->default(3);
            $table->primary(['user_id', 'area_id']);
            $table->index(['area_id', 'user_id']);
            $table->foreign(['user_id', 'role_id'], 'sfm_manager_role')
                ->references(['id', 'role_id'])->on('users');
        });
        $areaRule = '((role_id IN (1,2) AND area_id IS NOT NULL) OR (role_id IN (3,4) AND area_id IS NULL))';
        if (DB::getDriverName() === 'sqlite') {
            $rule = str_replace(['role_id', 'area_id'], ['NEW.role_id', 'NEW.area_id'], $areaRule);
            foreach (['INSERT', 'UPDATE'] as $action) {
                DB::unprepared("CREATE TRIGGER sfm_user_$action BEFORE $action ON users WHEN NOT $rule BEGIN SELECT RAISE(ABORT, 'Área incompatible'); END");
                DB::unprepared("CREATE TRIGGER sfm_manager_$action BEFORE $action ON area_manager WHEN NEW.role_id <> 3 BEGIN SELECT RAISE(ABORT, 'Se requiere gerente'); END");
            }
        } else {
            DB::statement("ALTER TABLE users ADD CONSTRAINT sfm_user_area CHECK $areaRule");
            DB::statement('ALTER TABLE area_manager ADD CONSTRAINT sfm_manager_only CHECK (role_id = 3)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('area_manager');
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS sfm_user_INSERT');
            DB::unprepared('DROP TRIGGER IF EXISTS sfm_user_UPDATE');
        } else {
            DB::statement('ALTER TABLE users DROP CONSTRAINT sfm_user_area');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropForeign(['role_id']);
            $table->dropIndex('sfm_user_scope');
            $table->dropUnique('sfm_user_role');
            $table->dropColumn(['role_id', 'area_id', 'active', 'session_version']);
        });
    }
};
