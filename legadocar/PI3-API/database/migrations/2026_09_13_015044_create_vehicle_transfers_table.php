<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_transfers', function (Blueprint $table) {
            // ID auto-incremento padrão, idêntico às outras tabelas
            $table->id();

            // Relacionamentos
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('current_owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('recipient_email');

            // Metadados do fluxo
            $table->enum('initiated_by', ['owner', 'buyer'])->default('buyer');

            // Códigos OTP Hasheados
            $table->string('owner_otp_hash');
            $table->string('recipient_otp_hash');

            // Confirmações individuais
            $table->dateTime('owner_validated_at')->nullable();
            $table->dateTime('recipient_validated_at')->nullable();

            // Controle de status e expiração
            $table->enum('status', ['pending', 'completed', 'cancelled', 'expired'])->default('pending');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            // Índices para consultas frequentes
            $table->index(['vehicle_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_transfers');
    }
};
