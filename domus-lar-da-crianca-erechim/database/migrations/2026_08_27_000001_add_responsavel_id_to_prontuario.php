<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // O prontuário mantém identidade própria; a chave registra o responsável
        // sem limitar o acesso dos demais profissionais autorizados do mesmo tipo.
        DB::unprepared(<<<'SQL'
ALTER TABLE "Prontuario"
    ADD COLUMN "responsavel_id" integer,
    ADD CONSTRAINT "Prontuario_responsavel_id_foreign"
        FOREIGN KEY ("responsavel_id") REFERENCES "Usuario" ("id")
        DEFERRABLE INITIALLY IMMEDIATE;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE "Prontuario"
    DROP CONSTRAINT IF EXISTS "Prontuario_responsavel_id_foreign",
    DROP COLUMN IF EXISTS "responsavel_id";
SQL);
    }
};