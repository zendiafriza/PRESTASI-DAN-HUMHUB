<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('game_sessions')) {
            Schema::create('game_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('title');
                $table->string('category', 64)->default('Pengamanan Anak');
                $table->string('difficulty', 32)->default('Mudah'); // Mudah | Menengah | Menantang
                $table->string('video_title');
                $table->unsignedSmallInteger('video_duration_sec')->default(60);
                $table->string('video_url')->nullable();
                $table->json('video_chapters');
                $table->unsignedSmallInteger('time_per_question')->default(20);
                $table->unsignedSmallInteger('xp_per_correct')->default(25);
                $table->unsignedSmallInteger('coin_reward')->default(30);
                $table->string('gradient', 120)->default('linear-gradient(135deg,#4F46E5 0%,#7C3AED 100%)');
                $table->string('icon', 16)->default('🎮');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('game_questions')) {
            Schema::create('game_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('game_sessions')->cascadeOnDelete();
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->text('question');
                $table->json('options');
                $table->unsignedTinyInteger('correct_index')->default(0);
                $table->text('explanation')->nullable();
                $table->unsignedSmallInteger('points')->default(1000);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('game_attempts')) {
            Schema::create('game_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('game_sessions')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('video_completed')->default(true);
                $table->unsignedInteger('score')->default(0);
                $table->unsignedTinyInteger('correct_count')->default(0);
                $table->unsignedTinyInteger('total_questions')->default(0);
                $table->unsignedTinyInteger('max_streak')->default(0);
                $table->unsignedTinyInteger('accuracy_pct')->default(0);
                $table->unsignedSmallInteger('time_spent_sec')->default(0);
                $table->unsignedSmallInteger('xp_earned')->default(0);
                $table->unsignedSmallInteger('coins_earned')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('game_attempts');
        Schema::dropIfExists('game_questions');
        Schema::dropIfExists('game_sessions');
    }
};
