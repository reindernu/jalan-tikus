<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waypoints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->addColumn('jsonb', 'name');
            $table->addColumn('jsonb', 'warning')->nullable();
            $table->string('google_maps_url')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE waypoints ADD COLUMN location geography(Point, 4326) NOT NULL');
        DB::statement('CREATE INDEX waypoints_location_gist ON waypoints USING GIST (location)');
    }

    public function down(): void
    {
        Schema::dropIfExists('waypoints');
    }
};
