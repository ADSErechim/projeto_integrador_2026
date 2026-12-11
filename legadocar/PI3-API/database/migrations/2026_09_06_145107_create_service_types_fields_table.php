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
        Schema::create('service_type_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_type_id')->constrained('service_types')->cascadeOnDelete();

            $table->string('name');
            $table->string('display_name');
            $table->string('field_type'); // text, number, select, etc.
            $table->string('description')->nullable();
            $table->json('options')->nullable(); // Lista de opções para selects/radios

            $table->boolean('required')->default(false);
            $table->foreignId('required_if_field_filled')
                ->nullable()
                ->constrained('service_type_fields')
                ->nullOnDelete();

            $table->unsignedInteger('order')->default(0);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            // Evita dois campos com mesmo slug técnico no mesmo serviço
            $table->unique(['service_type_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_type_fields');
    }
};
