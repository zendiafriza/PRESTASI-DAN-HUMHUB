<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 64)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('users', 'allowed_hubs')) {
                $table->json('allowed_hubs')->nullable()->after('initials');
            }
            if (! Schema::hasColumn('users', 'default_hub')) {
                $table->string('default_hub', 32)->default('home')->after('allowed_hubs');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'allowed_hubs', 'default_hub']);
        });
    }
};
