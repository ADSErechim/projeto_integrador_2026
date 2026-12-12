<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Services\Backup\FalhaBackup;
use App\Services\Backup\RotinaBackup;
use Illuminate\Console\Command;

/**
 * Confere um backup sem restaurá-lo. Serve tanto para o arquivo da pasta do
 * servidor quanto para uma cópia trazida de volta do HD externo.
 */
class VerificarBackup extends Command
{
    protected $signature = 'backup:verificar {arquivo? : Caminho do ZIP; sem ele, verifica o backup mais recente da pasta do servidor}';

    protected $description = 'Confere a integridade de um backup (senha, cada arquivo e a leitura do banco), sem alterar nada';

    public function handle(RotinaBackup $rotina): int
    {
        $registro = null;
        $caminho = $this->argument('arquivo');

        if ($caminho === null) {
            $registro = Backup::query()->where('status', Backup::STATUS_CONCLUIDO)->orderByDesc('iniciadoEm')->first();
            if ($registro === null || ! $registro->arquivoExiste()) {
                $this->error('Nenhum backup disponível na pasta do servidor.');

                return self::FAILURE;
            }
            $caminho = $registro->caminho();
        } else {
            // Um arquivo da própria pasta do servidor registra a verificação
            // no histórico; uma cópia de HD externo só é conferida.
            $registro = Backup::query()->where('arquivo', basename($caminho))->first();
        }

        $this->info("Verificando {$caminho}...");

        try {
            $resultado = $rotina->verificar($caminho, $registro);
        } catch (FalhaBackup $erro) {
            $this->error($erro->getMessage());

            return self::FAILURE;
        }

        if (! $resultado['ok']) {
            $this->error('O backup apresenta problemas:');
            foreach ($resultado['problemas'] as $problema) {
                $this->line(" - {$problema}");
            }

            return self::FAILURE;
        }

        $this->info(sprintf('Backup íntegro: %d item(ns) conferido(s); banco com %d objeto(s).', $resultado['itens'], $resultado['objetosBanco']));

        return self::SUCCESS;
    }
}
