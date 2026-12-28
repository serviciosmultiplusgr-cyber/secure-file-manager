<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('area_id')->nullable()->constrained('areas');
            $table->unsignedTinyInteger('owner_role_id');
            $table->foreign('owner_role_id')->references('id')->on('roles');
            $table->string('original_name', 160);
            $table->uuid('stored_name')->unique();
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->index(['area_id', 'deleted_at', 'created_at'], 'sfm_docs_area');
            $table->index(['user_id', 'deleted_at', 'created_at'], 'sfm_docs_owner');
        });
        $rule = '(size BETWEEN 1 AND 20971520 AND ((deleted_at IS NULL) = (deleted_by IS NULL)) AND ((owner_role_id = 4) = (area_id IS NULL)))';
        if (DB::getDriverName() === 'sqlite') {
            $rule = preg_replace('/\b(size|deleted_at|deleted_by|owner_role_id|area_id)\b/', 'NEW.$1', $rule);
            foreach (['INSERT', 'UPDATE'] as $action) {
                DB::unprepared("CREATE TRIGGER sfm_doc_$action BEFORE $action ON documents WHEN NOT $rule BEGIN SELECT RAISE(ABORT, 'Documento inválido'); END");
            }
        } else {
            DB::statement("ALTER TABLE documents ADD CONSTRAINT sfm_document_valid CHECK $rule");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
