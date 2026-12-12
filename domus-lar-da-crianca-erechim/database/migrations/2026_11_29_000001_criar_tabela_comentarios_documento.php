<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cria a tabela de comentários da coordenação por campo do documento.
 *
 * Cada campo de um documento pode ter no máximo 1 comentário ativo por vez
 * (garantido pelo índice único). Os comentários ficam visíveis apenas na tela
 * do sistema e nunca são impressos nos PDFs oficiais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comentario_documento', function (Blueprint $table): void {
            $table->id();

            // Tipo do documento (ex: 'acolhimento', 'visita', 'egresso', 'acompanhamento_psicologico')
            $table->string('documento_tipo', 60);
            // ID do registro na tabela correspondente ao tipo acima
            $table->unsignedBigInteger('documento_id');

            // Chave técnica do campo (ex: 'motivoAcolhimento') e rótulo legível para o usuário
            $table->string('campo_chave', 120);
            $table->string('campo_rotulo', 180);

            // Coordenador que escreveu a sugestão de correção
            $table->foreignId('autor_id')->constrained('Usuario')->cascadeOnDelete();
            $table->text('comentario');

            // Fluxo do comentário:
            // - PENDENTE: aguardando o autor do documento corrigir o campo
            // - CORRIGIDO: o autor editou o documento e aguarda aprovação do coordenador
            // - APROVADO: o coordenador aprovou a correção realizada
            $table->string('status', 20)->default('PENDENTE');

            $table->timestamp('resolvido_em')->nullable();
            $table->foreignId('resolvido_por_id')->nullable()->constrained('Usuario')->nullOnDelete();

            $table->timestamps();

            // Garante apenas 1 comentário ativo/registrado por campo em cada documento
            $table->unique(['documento_tipo', 'documento_id', 'campo_chave'], 'comentario_doc_campo_unico');
            $table->index(['documento_tipo', 'documento_id'], 'comentario_doc_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comentario_documento');
    }
};
