<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Original stories table (old schema). Migration 2026_12_28_000002 drops and recreates it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->addColumn('jsonb', 'title');
            $table->addColumn('jsonb', 'body')->nullable();
            $table->addColumn('jsonb', 'excerpt')->nullable();
            $table->string('contributor_name')->nullable();
            $table->addColumn('jsonb', 'contributor_description')->nullable();
            $table->string('spoken_language', 5)->nullable();
            $table->timestampTz('consent_at')->nullable();
            $table->string('status');
            $table->timestampsTz();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
