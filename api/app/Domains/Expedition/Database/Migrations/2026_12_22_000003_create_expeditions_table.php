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
        Schema::create('expeditions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->addColumn('jsonb', 'title');
            $table->addColumn('jsonb', 'tagline');
            $table->addColumn('jsonb', 'summary');
            $table->string('transport');
            $table->smallInteger('days');
            $table->smallInteger('distance_km');
            $table->string('difficulty');
            $table->addColumn('jsonb', 'best_season')->nullable();
            $table->addColumn('jsonb', 'start_area');
            $table->string('tiles_path')->nullable();
            $table->smallInteger('min_zoom')->nullable();
            $table->smallInteger('max_zoom')->nullable();
            $table->string('status');
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE expeditions ADD COLUMN bounds geography(Polygon, 4326)');
        DB::statement('CREATE INDEX expeditions_bounds_gist ON expeditions USING GIST (bounds)');
    }

    public function down(): void
    {
        Schema::dropIfExists('expeditions');
    }
};
