<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::drop('stories');

        Schema::create('stories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('expedition_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->foreignUuid('waypoint_id')->nullable()->constrained('waypoints')->restrictOnDelete();
            $table->smallInteger('sort_order')->default(0);
            $table->addColumn('jsonb', 'title');
            $table->addColumn('jsonb', 'body')->nullable();
            $table->string('status');
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['expedition_id', 'parent_id', 'sort_order']);
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('stories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
