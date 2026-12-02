<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cria a tabela de notificações internas (exibidas apenas dentro do sistema).
 *
 * Usada para avisar o autor do documento quando o coordenador deixa uma
 * sugestão de correção, e para avisar o coordenador quando o autor salva a
 * correção para aprovação.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacao_sistema', function (Blueprint $table): void {
            $table->id();

            // Usuário que vai receber a notificação no sininho do sistema
            $table->foreignId('usuario_id')->constrained('Usuario')->cascadeOnDelete();
            // Usuário que gerou a ação (coordenador ou autor do documento)
            $table->foreignId('remetente_id')->nullable()->constrained('Usuario')->nullOnDelete();

            // Tipo: SUGESTAO_CORRECAO, CORRECAO_ENVIADA ou CORRECAO_APROVADA
            $table->string('tipo', 40);
            $table->string('titulo', 180);
            $table->text('mensagem');

            // Link direto para abrir a tela de edição/revisão do documento
            $table->string('url_destino', 500);

            // Data em que o usuário clicou ou leu a notificação (null = não lida)
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'lida_em'], 'notificacao_usuario_lida_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacao_sistema');
    }
};
