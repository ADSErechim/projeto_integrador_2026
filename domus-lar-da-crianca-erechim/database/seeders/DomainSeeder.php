<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carrega a base sintética de domínio: acolhidos, fichas, visitas, egressos,
 * acompanhamentos e a equipe fictícia que os assina. Recusa rodar em
 * produção.
 */
class DomainSeeder extends Seeder
{
    /**
     * Dados sintéticos de domínio, versionados junto ao esquema.
     *
     * O SQL acompanha as migrations: quem mudar o esquema atualiza este
     * arquivo no mesmo commit, ou o próximo migrate:fresh --seed quebra.
     */
    private const ARQUIVO = __DIR__.'/dados/dominio_sintetico.sql';

    public function run(): void
    {
        // O arquivo contém somente dados sintéticos para desenvolvimento e testes.
        if (app()->environment('production')) {
            $this->command?->warn('O seed sintético não deve ser executado em produção.');

            return;
        }

        // Versionado: a ausência é erro de instalação, não caso a contornar.
        if (! is_file(self::ARQUIVO)) {
            throw new RuntimeException('Seed de domínio não encontrada: '.self::ARQUIVO);
        }

        // Executa o SQL com os ids explícitos e a ressincronização das
        // sequências do PostgreSQL ao final do arquivo.
        DB::unprepared(file_get_contents(self::ARQUIVO));
    }
}
