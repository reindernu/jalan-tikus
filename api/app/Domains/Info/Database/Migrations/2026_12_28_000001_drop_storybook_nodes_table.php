<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('storybook_nodes');
    }

    public function down(): void
    {
        // Intentionally left empty — restoring this table is out of scope.
    }
};
