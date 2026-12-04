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
        Schema::table('service_type_fields', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('order');
            $table->dropForeign(['required_if_field_filled']);
            $table->string('required_if_field_filled', 255)
                ->nullable()
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_type_fields', function (Blueprint $table) {
            $table->dropColumn('is_active');
            $table->unsignedBigInteger('required_if_field_filled')
                ->nullable()
                ->change();
            $table->foreign('required_if_field_filled')
                ->references('id')
                ->on('service_type_fields')
                ->nullOnDelete();
        });
    }
};
