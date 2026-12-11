<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Source: VillaOps users migration (uuid key, citext email on PostgreSQL), without account_id.
 * Uses timestampsTz/timestampTz (pgsql only; decision: starter migrations use timezone-aware types).
 * Replaces Laravel's default database/migrations/0001_01_01_000000_create_users_table.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email');
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('locale', 5)->default('en');
            $table->boolean('active')->default(true);
            $table->rememberToken();
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            // case-insensitive email at database level (MySQL collations are case-insensitive already)
            DB::statement('ALTER TABLE users ALTER COLUMN email TYPE citext USING email::citext');
        }
        Schema::table('users', fn (Blueprint $table) => $table->unique('email'));

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
