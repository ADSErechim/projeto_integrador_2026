<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Services\Backup\FalhaBackup;
use App\Services\Backup\RotinaBackup;
use Illuminate\Console\Command;

/**
 * Comando chamado pela rotina noturna (routes/console.php) e disponível para
 * uso manual no terminal. A lógica fica em RotinaBackup; ver docs/BACKUP.md.
 */
class GerarBackup extends Command
{
    protected $signature = 'backup:gerar {--agendado : Marca o backup como gerado pela rotina noturna}';

    protected $description = 'Gera um backup completo e protegido por senha (banco + documentos digitalizados + PDFs emitidos)';

    public function handle(RotinaBackup $rotina): int
    {
        $this->info('Gerando backup... pode levar alguns minutos, conforme o tamanho do acervo.');

        try {
            $backup = $rotina->gerar($this->option('agendado') ? Backup::ORIGEM_AGENDADO : Backup::ORIGEM_MANUAL);
        } catch (FalhaBackup $erro) {
            $this->error($erro->getMessage());

            return self::FAILURE;
        }

        $this->line(sprintf('Arquivo : %s', $backup->caminho()));
        $this->line(sprintf('Tamanho : %s', number_format($backup->bytes / 1048576, 1, ',', '.').' MB'));
        foreach ($backup->resumo['discos'] ?? [] as $disco => $dados) {
            $this->line(sprintf('%-8s: %d arquivo(s)', $disco, $dados['arquivos']));
        }
        $this->info('Backup concluído.');

        return self::SUCCESS;
    }
}
