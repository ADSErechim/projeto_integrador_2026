<?php

namespace App\Console\Commands;

use App\Services\CatalogoDocumentos;
use App\Services\GeradorDocumento;
use App\Support\DocumentoParaEmissao;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Gera os documentos institucionais em PDF a partir de registros reais do banco.
 *
 * Existe para encurtar o ciclo de iteração enquanto os templates estão sendo
 * desenhados: sem rota, sem controller e sem autenticação. A saída vai para
 * storage/app/documentos-teste, fora de public/, porque os documentos trazem
 * dados pessoais de menores.
 *
 * O que cada tipo carrega e como é intitulado vem do CatalogoDocumentos — o
 * comando só decide onde gravar e o que imprimir no terminal.
 */
class GerarDocumentoTeste extends Command
{
    protected $signature = 'documento:teste
                            {tipo? : acolhimento, visita ou egresso (omita para gerar todos)}
                            {--registro= : ID do registro específico (exige o tipo)}
                            {--html : Grava o HTML em vez do PDF, para iterar no layout pelo navegador}';

    protected $description = 'Gera os documentos institucionais em PDF a partir dos dados do banco';

    public function handle(CatalogoDocumentos $catalogo, GeradorDocumento $gerador): int
    {
        try {
            $tipos = $this->tiposSolicitados($catalogo);
        } catch (InvalidArgumentException $erro) {
            $this->error($erro->getMessage());

            return self::INVALID;
        }

        $registro = $this->option('registro');

        if ($registro !== null && count($tipos) > 1) {
            $this->error('A opção --registro exige que o tipo seja informado.');

            return self::INVALID;
        }

        $diretorio = config('documentos.dir_saida_teste');
        $gerados = 0;

        foreach ($tipos as $tipo) {
            $registros = $catalogo->registros($tipo, $registro === null ? null : (int) $registro);

            if ($registros->isEmpty()) {
                $this->warn(sprintf('  %s: nenhum registro encontrado.', $catalogo->rotulo($tipo)));

                continue;
            }

            $this->line(sprintf('<comment>%s</comment>', $catalogo->rotulo($tipo)));

            foreach ($registros as $modelo) {
                $documento = $catalogo->montar($tipo, $modelo);
                $caminho = $this->gravar($gerador, $documento, $diretorio);
                $gerados++;

                $this->line(sprintf(
                    '  <info>%s</info> (%s KB)',
                    basename($caminho),
                    number_format(filesize($caminho) / 1024, 1, ',', '.'),
                ));
            }

            $this->newLine();
        }

        if ($gerados === 0) {
            $this->error('Nenhum documento gerado. O banco foi semeado? (php artisan db:seed)');

            return self::FAILURE;
        }

        $this->info(sprintf('%d documento(s) gerado(s) em %s', $gerados, $diretorio));

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function tiposSolicitados(CatalogoDocumentos $catalogo): array
    {
        $tipo = $this->argument('tipo');

        if ($tipo === null) {
            return $catalogo->tipos();
        }

        if (! in_array($tipo, $catalogo->tipos(), true)) {
            throw new InvalidArgumentException(
                sprintf('Tipo desconhecido: %s. Use um de: %s.', $tipo, implode(', ', $catalogo->tipos()))
            );
        }

        return [$tipo];
    }

    /**
     * Grava o documento e devolve o caminho do arquivo produzido.
     *
     * Enquanto o layout está sendo ajustado, ver o HTML no navegador dá
     * retorno imediato; o PDF só é necessário para validar paginação,
     * cabeçalho e rodapé.
     */
    private function gravar(GeradorDocumento $gerador, DocumentoParaEmissao $documento, string $diretorio): string
    {
        if (! $this->option('html')) {
            return $gerador->gerarEmArquivo(
                $documento->view,
                "{$diretorio}/{$documento->nomeArquivo}.pdf",
                $documento->dados,
                $documento->opcoes,
            );
        }

        $caminho = "{$diretorio}/{$documento->nomeArquivo}.html";

        if (! is_dir($diretorio)) {
            mkdir($diretorio, 0775, true);
        }

        file_put_contents(
            $caminho,
            view('documentos.estilo')->render() . view($documento->view, $documento->dados)->render(),
        );

        return $caminho;
    }
}
