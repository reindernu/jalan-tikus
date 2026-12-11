<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Source: VillaOps Shared create_extensions migration (btree_gist + citext), PostgreSQL only.
 * citext and btree_gist are trusted extensions, so the database owner may create them.
 * PostGIS is not trusted: create it as postgres on the server (step 07) and in DDEV (step 01).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
    }

    public function down(): void
    {
        // extensions stay: other objects may depend on them
    }
};
