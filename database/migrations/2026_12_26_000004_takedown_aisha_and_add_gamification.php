<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ============ 1. TAKEDOWN AISHA ============ */
        Schema::dropIfExists('aisha_custom_assessments');
        Schema::dropIfExists('pembela_sessions');
        Schema::dropIfExists('aisha_analyses');
        Schema::dropIfExists('aisha_sociometry_edges');
        Schema::dropIfExists('aisha_sociometry_nodes');
        Schema::dropIfExists('aisha_schools');

        // Remove AISHA user & references from existing tables
        if (Schema::hasTable('users')) {
            DB::table('users')->where('username', 'aisha')->orWhere('role', 'aisha_guru')->delete();
            $users = DB::table('users')->get();
            foreach ($users as $u) {
                $hubs = json_decode($u->allowed_hubs ?? '[]', true);
                if (is_array($hubs)) {
                    $filtered = array_values(array_filter($hubs, fn ($h) => $h !== 'aisha' && $h !== 'home'));
                    if (empty($filtered)) {
                        $filtered = ['prestasi'];
                    }
                    $defaultHub = $u->default_hub === 'aisha' || $u->default_hub === 'home' ? $filtered[0] : $u->default_hub;
                    DB::table('users')->where('id', $u->id)->update([
                        'allowed_hubs' => json_encode($filtered),
                        'default_hub' => $defaultHub,
                    ]);
                }
            }
        }
        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')->where('hub', 'AISHA')->delete();
        }
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('hub', 'aisha')->delete();
        }

        /* ============ 2. GAMIFIKASI PRESTASI ============ */
        if (! Schema::hasTable('gamification_profiles')) {
            Schema::create('gamification_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('xp')->default(0);
                $table->unsignedInteger('coins')->default(0);
                $table->unsignedSmallInteger('level')->default(1);
                $table->unsignedSmallInteger('streak_days')->default(0);
                $table->unsignedSmallInteger('best_streak')->default(0);
                $table->date('last_activity_date')->nullable();
                $table->date('daily_checked_in_date')->nullable();
                $table->string('equipped_title', 80)->default('Pelajar Baru');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gamification_badges')) {
            Schema::create('gamification_badges', function (Blueprint $table) {
                $table->id();
                $table->string('code', 48)->unique();
                $table->string('name', 100);
                $table->string('description');
                $table->string('icon', 16)->default('🏅');
                $table->string('color', 24)->default('#0F5FA6');
                $table->string('category', 32)->default('Belajar');
                $table->unsignedInteger('xp_reward')->default(50);
                $table->string('criteria_type', 48); // xp | modules | quizzes | perfect | certs | streak | webinars | rewards
                $table->unsignedInteger('criteria_value')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_badges')) {
            Schema::create('user_badges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('badge_id')->constrained('gamification_badges')->cascadeOnDelete();
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'badge_id']);
            });
        }

        if (! Schema::hasTable('gamification_quests')) {
            Schema::create('gamification_quests', function (Blueprint $table) {
                $table->id();
                $table->string('code', 48)->unique();
                $table->string('title', 120);
                $table->string('description');
                $table->string('quest_type', 24)->default('harian'); // harian | mingguan
                $table->string('action_key', 48); // checkin | module | quiz | webinar | bookmark | competency
                $table->unsignedSmallInteger('target_count')->default(1);
                $table->unsignedInteger('xp_reward')->default(40);
                $table->unsignedInteger('coin_reward')->default(15);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_quests')) {
            Schema::create('user_quests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('quest_id')->constrained('gamification_quests')->cascadeOnDelete();
                $table->unsignedSmallInteger('progress')->default(0);
                $table->boolean('completed')->default(false);
                $table->boolean('claimed')->default(false);
                $table->date('period_date')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'quest_id']);
            });
        }

        if (! Schema::hasTable('gamification_xp_logs')) {
            Schema::create('gamification_xp_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->integer('xp_amount')->default(0);
                $table->integer('coin_amount')->default(0);
                $table->string('source', 48);
                $table->string('description');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gamification_rewards')) {
            Schema::create('gamification_rewards', function (Blueprint $table) {
                $table->id();
                $table->string('code', 48)->unique();
                $table->string('name', 120);
                $table->string('description');
                $table->string('icon', 16)->default('🎁');
                $table->string('category', 48)->default('Gelar Digital');
                $table->unsignedInteger('cost_coins')->default(50);
                $table->integer('stock')->default(99);
                $table->string('unlock_title', 80)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_rewards')) {
            Schema::create('user_rewards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('reward_id')->constrained('gamification_rewards')->cascadeOnDelete();
                $table->timestamp('redeemed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_rewards');
        Schema::dropIfExists('gamification_rewards');
        Schema::dropIfExists('gamification_xp_logs');
        Schema::dropIfExists('user_quests');
        Schema::dropIfExists('gamification_quests');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('gamification_badges');
        Schema::dropIfExists('gamification_profiles');
    }
};
