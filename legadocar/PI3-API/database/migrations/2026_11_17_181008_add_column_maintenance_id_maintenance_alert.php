<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('maintenance_alerts', function (Blueprint $table) {
            $table->foreignId('maintenance_id')
                ->nullable()
                ->after('status')
                ->constrained('maintenances')
                ->nullOnDelete();
            $table->dateTime('mileage_notified_at')
                ->nullable()
                ->after('mileage_due');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_alerts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_id');
            $table->dropColumn('mileage_notified_at');
        });
    }
};
