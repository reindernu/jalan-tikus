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
        Schema::create('voices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('waypoint_id')->nullable()->constrained('waypoints')->restrictOnDelete();
            $table->integer('radius_m')->nullable();
            $table->addColumn('jsonb', 'title');
            $table->addColumn('jsonb', 'body')->nullable();
            $table->string('contributor_name')->nullable();
            $table->addColumn('jsonb', 'contributor_description')->nullable();
            $table->string('spoken_language', 5)->nullable();
            $table->timestampTz('consent_at')->nullable();
            $table->string('status');
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE voices ADD COLUMN location geography(Point, 4326)');
    }

    public function down(): void
    {
        Schema::dropIfExists('voices');
    }
};
