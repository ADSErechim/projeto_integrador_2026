<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adiciona o identificador do usuário que cadastrou o Egresso.
 *
 * Assim como FichaAcolhimento, VisitaDomiciliar e AcompanhamentoPsicologico
 * já guardam quem criou o registro, o Egresso passa a guardar o autor para
 * saber exatamente quem é o responsável legal que pode editar o documento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Egresso', function (Blueprint $table): void {
            $table->foreignId('assistente_social_id')
                ->nullable()
                ->constrained('Usuario')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('Egresso', function (Blueprint $table): void {
            $table->dropForeign(['assistente_social_id']);
            $table->dropColumn('assistente_social_id');
        });
    }
};
