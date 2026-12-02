<?php

namespace App\Console\Commands;

use App\Models\DocumentoDigitalizado;
use App\Models\DocumentoGerado;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Remove dos acervos os arquivos que nenhuma linha do banco referencia.
 *
 * Órfãos aparecem quando a gravação em disco conclui e a transação seguinte
 * falha, ou quando linhas são removidas direto no banco. A varredura é por
 * CAMINHO, e não por linha: como os arquivos são endereçados pelo hash do
 * conteúdo, duas linhas de conteúdo idêntico — um registro editado e depois
 * revertido, ou o reenvio do mesmo escaneado — apontam para o mesmo arquivo,
 * e apagá-lo ao remover uma delas quebraria a outra.
 *
 * Os dois acervos são varridos SEPARADAMENTE, cada um contra a sua própria
 * tabela. Tratá-los como um só apagaria todo o acervo digitalizado, que não
 * aparece em DocumentoGerado.
 */
class LimparDocumentosOrfaos extends Command
{
    protected $signature = 'documentos:limpar-orfaos
                            {--aplicar : Remove de fato; sem esta opção apenas lista o que seria removido}';

    protected $description = 'Remove arquivos dos acervos de documentos que não são referenciados no banco';

    public function handle(): int
    {
        $total = 0;
        $bytes = 0;

        foreach ($this->acervos() as $rotulo => $acervo) {
            [$removidos, $tamanho] = $this->varrer($rotulo, $acervo['disco'], $acervo['referenciados']);
            $total += $removidos;
            $bytes += $tamanho;
        }

        if ($total === 0) {
            $this->info('Nenhum arquivo órfão encontrado.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info(sprintf(
            '%d arquivo(s), %s KB%s',
            $total,
            number_format($bytes / 1024, 1, ',', '.'),
            $this->option('aplicar') ? ' removido(s).' : '. Use --aplicar para remover.',
        ));

        return self::SUCCESS;
    }

    /**
     * Cada acervo com o disco onde vive e os caminhos que o banco conhece.
     *
     * @return array<string, array{disco: string, referenciados: Collection<string, int>}>
     */
    private function acervos(): array
    {
        return [
            'Documentos emitidos' => [
                'disco' => (string) config('documentos.disco'),
                // flip() transforma a lista em chaves, para que a comparação
                // por arquivo seja uma busca em memória e não uma consulta.
                'referenciados' => DocumentoGerado::query()->pluck('caminho')->flip(),
            ],
            'Documentos digitalizados' => [
                'disco' => (string) config('documentos.digitalizacao.disco'),
                'referenciados' => DocumentoDigitalizado::query()->pluck('caminho')->flip(),
            ],
        ];
    }

    /**
     * @param  Collection<string, int>  $referenciados
     * @return array{0: int, 1: int}  Quantidade e total de bytes dos órfãos.
     */
    private function varrer(string $rotulo, string $nomeDisco, Collection $referenciados): array
    {
        $disco = Storage::disk($nomeDisco);

        if (! $disco->exists('')) {
            return [0, 0];
        }

        $orfaos = collect($disco->allFiles())->reject(
            static fn (string $caminho): bool => $referenciados->has($caminho)
        );

        if ($orfaos->isEmpty()) {
            return [0, 0];
        }

        $this->line(sprintf('<comment>%s</comment> (disco %s)', $rotulo, $nomeDisco));

        $bytes = 0;

        foreach ($orfaos as $caminho) {
            $tamanho = $disco->size($caminho);
            $bytes += $tamanho;

            $this->line(sprintf(
                '  %s %s (%s KB)',
                $this->option('aplicar') ? '<fg=red>removido</>' : '<comment>órfão</comment>',
                $caminho,
                number_format($tamanho / 1024, 1, ',', '.'),
            ));

            if ($this->option('aplicar')) {
                $disco->delete($caminho);
            }
        }

        return [$orfaos->count(), $bytes];
    }
}
