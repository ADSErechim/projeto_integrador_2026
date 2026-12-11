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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Quem executou a ação (nullable para comandos via CLI/Jobs do sistema)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Relação polimórfica (Ex: auditable_type = 'App\Models\Maintenance', auditable_id = 1)
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');

            // Ação executada
            $table->string('event', 50);

            // Payloads de alteração
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Rastreamento de rede
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            // Apenas created_at (registros de auditoria são imutáveis/append-only)
            $table->dateTime('created_at')->useCurrent();

            // Índices de performance para consultas frequentes
            $table->index(['auditable_type', 'auditable_id'], 'audit_logs_auditable_index');
            $table->index('event');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
