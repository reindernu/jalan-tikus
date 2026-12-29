<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedition_practical', function (Blueprint $table) {
            $table->foreignUuid('expedition_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('practical_id')->constrained()->cascadeOnDelete();
            $table->primary(['expedition_id', 'practical_id']);
            $table->smallInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedition_practical');
    }
};
