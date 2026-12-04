<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            // Cria a coluna `deleted_at` (nullable timestamp)
            $table->softDeletesDatetime()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            // Remove a coluna se a migration for revertida
            $table->dropSoftDeletes();
        });
    }
};
