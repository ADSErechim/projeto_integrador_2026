<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Marca a senha definida pela coordenação, para exigir a troca no acesso.
 *
 * A coordenação define a senha no cadastro do colaborador e quando a
 * redefine (o sistema não envia e-mail, então não há recuperação de senha
 * pelo próprio usuário). Enquanto a marca estiver ligada, o usuário só
 * alcança a tela de troca de senha.
 *
 * As contas existentes ficam com a marca desligada: só contas criadas ou
 * redefinidas daqui em diante precisam trocar a senha.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE "Usuario"
    ADD COLUMN "senhaProvisoria" boolean NOT NULL DEFAULT false;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE "Usuario" DROP COLUMN IF EXISTS "senhaProvisoria";');
    }
};
