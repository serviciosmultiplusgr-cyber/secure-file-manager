<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('created_at', 6);
            $table->string('action', 40);
            // Copias históricas sin FK: admiten correos desconocidos e identificadores denegados.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_snapshot', 540);
            $table->string('role_snapshot', 32)->nullable();
            $table->unsignedBigInteger('area_id')->nullable();
            $table->string('area_snapshot', 100)->nullable();
            $table->uuid('document_id')->nullable()->index();
            $table->string('file_snapshot', 160)->nullable();
            $table->ipAddress('ip_address');
            $table->uuid('request_id')->index();
            $table->index(['area_id', 'action', 'id'], 'sfm_audit_area');
            $table->index(['user_id', 'id'], 'sfm_audit_user');
            $table->index(['action', 'id'], 'sfm_audit_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
