<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storybook_nodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('expedition_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('story_id')->constrained()->restrictOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->uuid('waypoint_id')->nullable();
            $table->foreign('waypoint_id')->references('id')->on('waypoints')->restrictOnDelete();
            $table->smallInteger('sort_order');
            $table->timestampsTz();
            $table->index(['expedition_id', 'parent_id', 'sort_order']);
        });

        Schema::table('storybook_nodes', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('storybook_nodes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storybook_nodes');
    }
};
