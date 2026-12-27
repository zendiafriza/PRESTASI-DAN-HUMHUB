<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extend users table with SPARK RBAC metadata
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('learner')->after('email'); // admin | key_user | partner | learner
            $table->string('organization')->nullable()->after('role');
            $table->string('initials', 8)->nullable()->after('organization');
        });

        /* ---------------- SHARED SPARK ---------------- */
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->string('hub', 64);
            $table->string('phase');
            $table->string('target_date', 64);
            $table->string('status', 32)->default('upcoming'); // active | upcoming | milestone | final
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('hub', 32)->default('home');
            $table->string('title');
            $table->text('description');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_label');
            $table->string('hub', 32);
            $table->text('action');
            $table->timestamps();
        });

        /* ---------------- PRESTASI (LMS) ---------------- */
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('title');
            $table->string('category', 100);
            $table->string('level', 100)->default('Pemula');
            $table->string('duration', 64)->default('2 Jam');
            $table->string('format', 100)->default('Mandiri + Kuis');
            $table->string('gradient')->default('linear-gradient(135deg, #0F5FA6 0%, #1C88D4 100%)');
            $table->text('summary');
            $table->boolean('certificate_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('course_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('title');
            $table->string('type', 64)->default('Bacaan Mandiri');
            $table->string('duration', 64)->default('30 mnt');
            $table->text('content');
            $table->boolean('is_quiz')->default(false);
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->text('question');
            $table->json('options');
            $table->unsignedInteger('correct_index')->default(0);
            $table->timestamps();
        });

        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->json('completed_module_ids')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedTinyInteger('quiz_score')->nullable();
            $table->boolean('quiz_passed')->default(false);
            $table->string('certificate_number', 100)->nullable();
            $table->boolean('bookmarked')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('pathways', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('audience');
            $table->string('duration', 64);
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('pathway_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pathway_id')->constrained('pathways')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('title');
            $table->string('duration', 64)->default('2 Jam');
            $table->string('status', 32)->default('pending'); // done | in_progress | locked | pending
            $table->timestamps();
        });

        Schema::create('webinars', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('event_date', 64);
            $table->string('event_time', 64);
            $table->string('speaker');
            $table->string('type', 64)->default('Webinar Mendatang');
            $table->unsignedInteger('capacity')->default(100);
            $table->unsignedInteger('registered_count')->default(0);
            $table->string('seats_label', 64)->nullable();
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('webinar_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webinar_id')->constrained('webinars')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['webinar_id', 'user_id']);
        });

        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type', 64); // Lessons Learned | Praktik Terbaik | Panduan
            $table->string('topic', 100);
            $table->string('year', 8)->default('2026');
            $table->string('format', 64)->default('PDF • 1,5 MB');
            $table->text('summary');
            $table->timestamps();
        });

        /* ---------------- HUMHUB ---------------- */
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('map_x')->default(300);
            $table->unsignedSmallInteger('map_y')->default(200);
            $table->string('status', 32)->default('Normal'); // Tanggap Darurat | Siaga | Waspada | Normal
            $table->string('alert_color', 16)->default('#0D7A66');
            $table->string('affected_label', 64)->default('—');
            $table->string('shelters_label', 64)->default('—');
            $table->string('active_actors_label', 64)->default('—');
            $table->text('summary');
            $table->text('needs');
            $table->timestamps();
        });

        Schema::create('sitreps', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('title');
            $table->string('region_name');
            $table->string('level', 32)->default('Waspada');
            $table->string('cluster', 100)->default('Lintas Klaster');
            $table->string('affected')->default('—');
            $table->string('author_name');
            $table->text('summary');
            $table->text('actions');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketplace_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32); // Permintaan | Penawaran
            $table->string('title');
            $table->string('category', 100);
            $table->string('region_name');
            $table->string('qty', 100);
            $table->string('owner_name');
            $table->string('status', 32)->default('Menunggu Review'); // Terbuka | Disetujui | Menunggu Review | Tercocokkan
            $table->string('urgency', 32)->default('Sedang'); // Tinggi | Sedang | Rendah
            $table->text('notes');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('humhub_tools', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('standard', 64);
            $table->string('category', 64);
            $table->string('version', 32)->default('v1.0');
            $table->string('format', 64)->default('PDF • 1,0 MB');
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('clusters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('lead');
            $table->unsignedInteger('members_count')->default(1);
            $table->string('next_meeting', 100);
            $table->text('topic');
            $table->timestamps();
        });

        Schema::create('cluster_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cluster_id')->constrained('clusters')->cascadeOnDelete();
            $table->string('author_name');
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('thread_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('cluster_threads')->cascadeOnDelete();
            $table->string('author_name');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('community_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('region_name');
            $table->string('category', 64);
            $table->string('status', 32)->default('Diterima'); // Diterima | Ditindaklanjuti | Selesai
            $table->text('note');
            $table->string('source_label')->default('Laporan Komunitas (Anonim)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_feedback');
        Schema::dropIfExists('thread_replies');
        Schema::dropIfExists('cluster_threads');
        Schema::dropIfExists('clusters');
        Schema::dropIfExists('humhub_tools');
        Schema::dropIfExists('marketplace_items');
        Schema::dropIfExists('sitreps');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('resources');
        Schema::dropIfExists('webinar_registrations');
        Schema::dropIfExists('webinars');
        Schema::dropIfExists('pathway_steps');
        Schema::dropIfExists('pathways');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('course_modules');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('milestones');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'organization', 'initials']);
        });
    }
};
