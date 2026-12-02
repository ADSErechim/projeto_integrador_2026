<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dá coluna aos campos que o formulário da ficha coletava e descartava.
 *
 * Desde a primeira versão a tela pedia quem encaminhou a criança, o horário,
 * o cargo de quem a recebeu, o responsável na entrada e a documentação
 * entregue, mas o AcolhimentoController não validava nem gravava nada disso.
 * O que a equipe digitava se perdia no envio.
 *
 * O motivo do acolhimento já tinha coluna (motivoAcolhimento) e linha no PDF;
 * faltava o campo na tela, e por isso ele não entra aqui.
 *
 * A documentação entregue vai em JSON, no mesmo formato da lista do egresso
 * (FichaDocumentosEgresso.listaDocumentosAnexos): são dez itens fixos com
 * "entregue" e uma observação cada, sempre lidos juntos, e o registro precisa
 * mostrar o que faltou tanto quanto o que foi entregue.
 *
 * Fichas já gravadas ficam com as colunas nulas: o dado nunca foi guardado e
 * não há de onde recuperá-lo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE "FichaAcolhimento"
    ADD COLUMN "horarioAcolhimento" time,
    ADD COLUMN "encaminhadoPorNome" varchar,
    ADD COLUMN "encaminhadoPorCargo" varchar,
    ADD COLUMN "servidorCargo" varchar,
    ADD COLUMN "responsavelEntrada" varchar,
    ADD COLUMN "documentosEntregues" jsonb;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE "FichaAcolhimento"
    DROP COLUMN "horarioAcolhimento",
    DROP COLUMN "encaminhadoPorNome",
    DROP COLUMN "encaminhadoPorCargo",
    DROP COLUMN "servidorCargo",
    DROP COLUMN "responsavelEntrada",
    DROP COLUMN "documentosEntregues";
SQL);
    }
};
