<?php

namespace App\Console\Commands;

use App\Services\Backup\FalhaBackup;
use App\Services\Backup\RotinaBackup;
use Illuminate\Console\Command;

/**
 * Restaura um backup num banco vazio e numa pasta vazia.
 *
 * Nunca sobrescreve dados: serve para montar um servidor novo depois de uma
 * perda, ou para testar periodicamente que os backups restauram de fato. A
 * troca do banco em uso (apontar o .env para o banco restaurado) é um passo
 * manual e deliberado — ver docs/BACKUP.md.
 */
class RestaurarBackup extends Command
{
    protected $signature = 'backup:restaurar
        {arquivo : Caminho do ZIP de backup}
        {--banco= : Banco PostgreSQL de destino; criado se não existir, recusado se já tiver tabelas}
        {--arquivos= : Pasta vazia que recebe os documentos (padrão: storage/app/restauracao/<data>)}';

    protected $description = 'Restaura um backup num banco e numa pasta vazios, sem sobrescrever nada';

    public function handle(RotinaBackup $rotina): int
    {
        $agora = now(config('backup.fuso'));
        $banco = $this->option('banco') ?: 'domus_restaurado_'.$agora->format('Ymd_His');
        $pasta = $this->option('arquivos') ?: storage_path('app/restauracao/'.$agora->format('Y-m-d-His'));

        $this->line("Arquivo : {$this->argument('arquivo')}");
        $this->line("Banco   : {$banco}");
        $this->line("Pasta   : {$pasta}");

        if (! $this->confirm('Confirmar a restauração com esses destinos?', true)) {
            return self::FAILURE;
        }

        try {
            $resultado = $rotina->restaurar($this->argument('arquivo'), $banco, $pasta);
        } catch (FalhaBackup $erro) {
            $this->error($erro->getMessage());

            return self::FAILURE;
        }

        $this->info("Banco restaurado em \"{$resultado['banco']}\".");
        foreach ($resultado['arquivos'] as $disco => $quantidade) {
            $this->line(sprintf('%s: %d arquivo(s) em %s', $disco, $quantidade, $resultado['pasta'].DIRECTORY_SEPARATOR.$disco));
        }
        $this->newLine();
        $this->line('Para colocar o sistema no ar com esses dados, siga a seção "Restauração" de docs/BACKUP.md:');
        $this->line('apontar DB_DATABASE para o banco restaurado e copiar as pastas para storage/app.');

        return self::SUCCESS;
    }
}
