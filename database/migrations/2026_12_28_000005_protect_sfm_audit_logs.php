<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $reject = DB::getDriverName() === 'sqlite'
            ? "BEGIN SELECT RAISE(ABORT, 'Historial protegido'); END"
            : "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historial protegido'";
        foreach (['UPDATE', 'DELETE'] as $action) {
            $name = 'sfm_audit_no_'.strtolower($action);
            DB::unprepared("CREATE TRIGGER $name BEFORE $action ON audit_logs FOR EACH ROW $reject");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS sfm_audit_no_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS sfm_audit_no_update');
    }
};
