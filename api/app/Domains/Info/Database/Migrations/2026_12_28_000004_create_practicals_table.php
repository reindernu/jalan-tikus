<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practicals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->addColumn('jsonb', 'title');
            $table->addColumn('jsonb', 'body')->nullable();
            $table->boolean('add_to_every_expedition')->default(false);
            $table->string('status');
            $table->timestampsTz();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practicals');
    }
};
