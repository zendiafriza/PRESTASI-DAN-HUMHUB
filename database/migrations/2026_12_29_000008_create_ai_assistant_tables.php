<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_chat_messages')) {
            Schema::create('ai_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('site', 20)->default('prestasi')->index();
                $table->string('role', 16); // user | assistant
                $table->text('message');
                $table->string('intent', 64)->nullable();
                $table->json('actions_json')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'site', 'id']);
            });
        }

        if (! Schema::hasTable('ai_db_maintenance_logs')) {
            Schema::create('ai_db_maintenance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('site', 20)->default('prestasi');
                $table->string('action', 64);
                $table->unsignedInteger('affected_rows')->default(0);
                $table->text('summary');
                $table->json('details_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_db_maintenance_logs');
        Schema::dropIfExists('ai_chat_messages');
    }
};
