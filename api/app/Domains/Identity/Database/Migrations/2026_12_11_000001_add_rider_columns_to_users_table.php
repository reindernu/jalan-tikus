<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jalan Tikus rider columns. Extends the kit's starter users migration.
 * Riders log in via magic link or social auth, so password becomes nullable.
 * Note: locale (default 'en') is already in the starter migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('last_name');
            $table->string('google_id')->nullable()->unique()->after('locale');
            $table->string('facebook_id')->nullable()->unique()->after('google_id');
            $table->timestampTz('last_login_at')->nullable()->after('facebook_id');
            $table->string('password')->nullable()->change();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['display_name', 'google_id', 'facebook_id', 'last_login_at', 'deleted_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
