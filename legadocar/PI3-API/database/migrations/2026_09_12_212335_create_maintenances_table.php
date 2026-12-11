<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();

            // Restringe a exclusão física no banco para proteger a integridade do histórico
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            // Se o veículo tiver soft delete, você também pode trocar o cascadeOnDelete por restrictOnDelete aqui
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->constrained('service_types')->restrictOnDelete();

            $table->text('description')->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->date('service_date');
            $table->unsignedInteger('mileage');
            $table->json('payload')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['vehicle_id', 'service_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
