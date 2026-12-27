<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ================= AISHA & PEMBELA ================= */
        Schema::create('aisha_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 64); // Sekolah | Mitra Akademik | MGBK | Teknologi | Jaringan
            $table->string('level', 64)->nullable(); // SMP | SMA | Universitas | Asosiasi
            $table->string('region', 100)->default('Jawa Barat');
            $table->string('partnership_role');
            $table->string('status', 32)->default('Aktif');
            $table->timestamps();
        });

        Schema::create('aisha_sociometry_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('alias_name', 64); // Dummy/pseudonym only
            $table->string('class_name', 64)->default('VIII-A (Simulasi)');
            $table->unsignedSmallInteger('pos_x');
            $table->unsignedSmallInteger('pos_y');
            $table->string('risk_level', 24)->default('Normal'); // Normal | Perlu Perhatian | Risiko Tinggi
            $table->string('mbti_type', 16)->nullable();
            $table->string('disc_type', 16)->nullable();
            $table->unsignedTinyInteger('dev_assets_score')->default(28); // out of 40
            $table->string('learning_style', 32)->default('Visual');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('aisha_sociometry_edges', function (Blueprint $table) {
            $table->id();
            $table->string('source_code', 32);
            $table->string('target_code', 32);
            $table->string('relation_type', 32); // terdekat | disukai | berpengaruh | kooperatif | dihindari | diskusi | tidak_berpengaruh | tidak_dipercaya
            $table->timestamps();
        });

        Schema::create('aisha_analyses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('class_name', 64);
            $table->string('school_name');
            $table->string('assessments_used'); // Sociometry, MBTI, DISC, 40 Developmental Assets
            $table->decimal('bullying_risk_score', 3, 2)->default(2.50); // 1.00 - 5.00
            $table->text('social_findings');
            $table->text('bullying_findings');
            $table->text('psychological_findings');
            $table->text('class_recommendations');
            $table->text('rpp_recommendation');
            $table->text('individual_recommendation');
            $table->text('school_recommendation');
            $table->timestamps();
        });

        Schema::create('pembela_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('session_number'); // 0 = Boardgame, 1..5 = Modul
            $table->string('title');
            $table->string('focus_skill', 64);
            $table->unsignedSmallInteger('duration_min')->default(90);
            $table->string('format', 64)->default('Aktivitas Kelas');
            $table->text('objective');
            $table->text('activities');
            $table->boolean('completed')->default(false);
            $table->text('facilitator_note')->nullable();
            $table->timestamps();
        });

        Schema::create('aisha_custom_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('creator');
            $table->string('category', 64); // Anti-Perundungan | Mental Health | Kesiapan Kerja | TKA | Organisasi Inklusif | MGBK
            $table->string('status', 32)->default('Roadmap'); // Aktif | Pilot | Roadmap
            $table->text('description');
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamps();
        });

        /* ================= HUMHUB v15 ================= */
        Schema::create('response_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique(); // KES, GIZ, WASH, PDD, PA, LVH, KON, KLS, MEAL
            $table->string('icon', 16)->default('🛡️');
            $table->string('short_name', 64);
            $table->string('name');
            $table->string('english_name');
            $table->string('status', 32)->default('Aktif'); // Aktif | Siaga | Demobilisasi
            $table->unsignedTinyInteger('self_pct')->default(65); // 60 - 75
            $table->unsignedBigInteger('budget_idr')->default(1000000000);
            $table->unsignedTinyInteger('active_provinces')->default(2);
            $table->text('description');
            $table->string('standards');
            $table->json('activities');
            $table->json('modalities'); // {M, T, D}
            $table->json('indicators'); // [[label, target, actual]]
            $table->json('ip_mix'); // {NGO, Univ, Startup, Kom}
            $table->json('ip_roles'); // {NGO, Univ, Startup, Kom}
            $table->string('team_info');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('hub_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('tier')->default(1); // 0=T1, 1=T2, 2=Pendukung, 3=T3
            $table->string('tier_label', 32);
            $table->decimal('lon', 7, 3);
            $table->decimal('lat', 7, 3);
            $table->string('role_title');
            $table->string('coverage');
            $table->text('functions');
            $table->unsignedTinyInteger('provinces_count')->default(1);
            $table->unsignedSmallInteger('partners_count')->default(3);
            $table->unsignedSmallInteger('vendors_count')->default(2);
            $table->timestamps();
        });

        Schema::create('er_signals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('province', 100);
            $table->string('hazard', 100);
            $table->unsignedInteger('affected')->default(0);
            $table->unsignedInteger('displaced')->default(0);
            $table->boolean('schools_damaged')->default(false);
            $table->boolean('gov_declaration')->default(false);
            $table->unsignedTinyInteger('capacity_gap')->default(1); // 0..2
            $table->boolean('funding_ready')->default(true);
            $table->string('status', 32)->default('Menunggu Triage'); // Menunggu Triage | Alert Terbit | Diabaikan | Deklarasi ER
            $table->timestamps();
        });

        Schema::create('er_declarations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('signal_code', 32)->nullable();
            $table->string('province', 100);
            $table->string('hazard', 100);
            $table->string('scale', 24)->default('Penuh'); // Ringan | Menengah | Penuh
            $table->unsignedTinyInteger('partner_pct')->default(35); // 25..40
            $table->unsignedTinyInteger('partner_hubs')->default(2); // max 6
            $table->date('day_zero')->nullable();
            $table->json('units');
            $table->json('readiness_checks');
            $table->timestamps();
        });

        Schema::create('hh_economy_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('unit_code', 16);
            $table->string('item_type', 4); // P | J | L
            $table->string('icon', 16)->default('📦');
            $table->string('name');
            $table->unsignedBigInteger('price_idr');
            $table->unsignedSmallInteger('weight_kg')->default(0);
            $table->string('per_unit', 64);
            $table->string('segments', 8)->default('NIP'); // N, I, P
            $table->string('lead_time', 64);
            $table->string('vendor_name');
            $table->boolean('vendor_verified')->default(true);
            $table->text('description');
            $table->timestamps();
        });

        /* ================= PRESTASI v5 ================= */
        Schema::create('competency_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('domain', 100);
            $table->unsignedTinyInteger('self_level')->default(2); // 1..4
            $table->unsignedTinyInteger('org_maturity')->default(3); // 1..5
            $table->timestamps();
            $table->unique(['user_id', 'domain']);
        });

        Schema::create('org_certifications', function (Blueprint $table) {
            $table->id();
            $table->string('org_name');
            $table->string('province', 100);
            $table->unsignedTinyInteger('step')->default(1); // 0..5
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('level', 32)->nullable(); // Bronze | Silver | Gold | Platinum
            $table->string('assessor_name')->nullable();
            $table->json('docs_uploaded')->nullable(); // 6 booleans
            $table->string('note')->nullable();
            $table->boolean('is_current_org')->default(false);
            $table->timestamps();
        });

        Schema::create('lsp_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('field', 64);
            $table->string('level', 32); // Praktisi | Spesialis
            $table->string('title');
            $table->text('competency_units');
            $table->text('requirements');
            $table->string('status', 32)->default('Tersedia'); // Tersedia | Terdaftar Uji | Lulus
            $table->string('schedule_label')->nullable();
            $table->string('cert_number')->nullable();
            $table->timestamps();
        });

        Schema::create('expert_pool', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique(); // K-001, TRN-01, ...
            $table->string('pool_type', 16); // tal | trn | coa | men | asr
            $table->string('city', 64);
            $table->string('availability', 32)->default('Segera');
            $table->unsignedTinyInteger('years_exp')->default(5);
            $table->boolean('lsp_certified')->default(false);
            $table->boolean('has_field_evidence')->default(true);
            $table->json('competencies');
            $table->boolean('invited')->default(false);
            $table->timestamps();
        });

        Schema::create('spark_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('title');
            $table->string('organization');
            $table->string('location', 64);
            $table->string('job_type', 32); // Penuh waktu | Kontrak | Konsultan | Magang | Relawan
            $table->json('required_domains');
            $table->string('required_cert')->nullable();
            $table->unsignedSmallInteger('applicants_count')->default(8);
            $table->string('my_status', 32)->nullable(); // null | Dilamar | Shortlist | Diundang
            $table->timestamps();
        });

        Schema::create('mitra_programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('funder');
            $table->string('program_type', 64); // Beasiswa | Pelatihan sponsor | Peluang pendanaan
            $table->string('domain', 64);
            $table->unsignedInteger('quota')->default(20);
            $table->unsignedInteger('awarded')->default(0);
            $table->unsignedInteger('completed')->default(0);
            $table->text('criteria');
            $table->boolean('applied')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitra_programs');
        Schema::dropIfExists('spark_jobs');
        Schema::dropIfExists('expert_pool');
        Schema::dropIfExists('lsp_schemes');
        Schema::dropIfExists('org_certifications');
        Schema::dropIfExists('competency_assessments');
        Schema::dropIfExists('hh_economy_items');
        Schema::dropIfExists('er_declarations');
        Schema::dropIfExists('er_signals');
        Schema::dropIfExists('hub_nodes');
        Schema::dropIfExists('response_units');
        Schema::dropIfExists('aisha_custom_assessments');
        Schema::dropIfExists('pembela_sessions');
        Schema::dropIfExists('aisha_analyses');
        Schema::dropIfExists('aisha_sociometry_edges');
        Schema::dropIfExists('aisha_sociometry_nodes');
        Schema::dropIfExists('aisha_schools');
    }
};
