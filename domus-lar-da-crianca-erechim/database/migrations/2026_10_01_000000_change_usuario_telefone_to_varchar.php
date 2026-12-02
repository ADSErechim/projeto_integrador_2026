<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Telefone é texto, não quantidade: assim, zeros à esquerda são preservados.
        DB::unprepared(<<<'SQL'
ALTER TABLE "Usuario"
    ALTER COLUMN "telefone" TYPE varchar(20)
    USING "telefone"::varchar(20);
SQL);
    }

    public function down(): void
    {
        // O retorno a inteiro pressupõe que todos os valores armazenados contenham apenas dígitos.
        DB::unprepared(<<<'SQL'
ALTER TABLE "Usuario"
    ALTER COLUMN "telefone" TYPE integer
    USING "telefone"::integer;
SQL);
    }
};