<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // O tipo identifica a área profissional responsável pelo prontuário.
        // Ele permite compartilhar o registro com colegas da mesma área.
        DB::unprepared(<<<'SQL'
ALTER TABLE "Prontuario"
    ADD COLUMN "tipo" varchar;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE "Prontuario"
    DROP COLUMN IF EXISTS "tipo";
SQL);
    }
};