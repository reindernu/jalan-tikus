<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedition_waypoint', function (Blueprint $table) {
            $table->uuid('expedition_id');
            $table->uuid('waypoint_id');
            $table->primary(['expedition_id', 'waypoint_id']);
            $table->foreign('expedition_id')->references('id')->on('expeditions')->restrictOnDelete();
            $table->foreign('waypoint_id')->references('id')->on('waypoints')->restrictOnDelete();
            $table->smallInteger('sort_order');
            $table->smallInteger('day')->nullable();
            $table->addColumn('jsonb', 'warning')->nullable();
            $table->boolean('is_overnight')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedition_waypoint');
    }
};
