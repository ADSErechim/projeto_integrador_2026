<?php

namespace App\Services;

use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

/**
 * Gera os documentos institucionais em PDF a partir de views Blade.
 *
 * A classe devolve os bytes do PDF; quem chama decide o que fazer com eles
 * (gravar em disco, calcular hash, responder a um download). Isso mantém a
 * geração desacoplada do acervo (EmissorDocumento) e de uma eventual
 * assinatura digital.
 */
class GeradorDocumento
{
    /**
     * @param  array<string, mixed>  $configuracao  Bloco "documentos" do config.
     */
    public function __construct(private readonly array $configuracao)
    {
    }

    /**
     * Renderiza uma view de documento e devolve o PDF como string binária.
     *
     * @param  string  $view  View Blade dentro de resources/views/documentos.
     * @param  array<string, mixed>  $dados  Variáveis passadas à view.
     * @param  array<string, mixed>  $opcoes  titulo, titulo_cabecalho, referencia, rodape.
     */
    public function gerar(string $view, array $dados = [], array $opcoes = []): string
    {
        $mpdf = $this->criarMpdf();

        $mpdf->SetTitle($opcoes['titulo'] ?? 'Documento');
        $mpdf->SetAuthor($this->configuracao['metadados']['autor']);
        $mpdf->SetCreator($this->configuracao['metadados']['criador']);

        // O CSS institucional entra em modo de cabeçalho e o corpo em modo de
        // corpo. Além de mais eficiente, evita que o mPDF reinterprete o CSS a
        // cada bloco e produza herança de estilo inconsistente — relevante
        // porque a mesma folha serve a todos os documentos.
        $mpdf->WriteHTML(view('documentos.estilo')->render(), HTMLParserMode::HEADER_CSS);

        // Cabeçalho e rodapé são definidos pela API, e não por uma regra
        // @page { header: html_x }. Verificado no mPDF 8.3.1: com o CSS gravado
        // em chamada separada, o @page não enxerga os blocos <htmlpageheader>
        // (registrados só na gravação do corpo) e o documento sai sem
        // cabeçalho, rodapé nem numeração, sem nenhum aviso.
        $contexto = [
            'instituicao' => $this->configuracao['instituicao'],
            'documento' => [
                'titulo' => $opcoes['titulo_cabecalho'] ?? $opcoes['titulo'] ?? 'Documento',
                'referencia' => $opcoes['referencia'] ?? null,
                'rodape' => $opcoes['rodape'] ?? null,
            ],
        ];

        $mpdf->SetHTMLHeader(view('documentos.cabecalho', $contexto)->render());
        $mpdf->SetHTMLFooter(view('documentos.rodape', $contexto)->render());

        $mpdf->WriteHTML(view($view, $dados)->render(), HTMLParserMode::HTML_BODY);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * Gera o documento e grava em disco, devolvendo o caminho absoluto.
     */
    public function gerarEmArquivo(string $view, string $caminho, array $dados = [], array $opcoes = []): string
    {
        $diretorio = dirname($caminho);

        if (! is_dir($diretorio) && ! mkdir($diretorio, 0775, true) && ! is_dir($diretorio)) {
            throw new RuntimeException("Não foi possível criar o diretório de saída: {$diretorio}");
        }

        file_put_contents($caminho, $this->gerar($view, $dados, $opcoes));

        return $caminho;
    }

    /**
     * Instancia o mPDF já com a configuração institucional aplicada.
     */
    private function criarMpdf(): Mpdf
    {
        $tempDir = $this->configuracao['temp_dir'];

        // O mPDF não cria o diretório temporário; sem ele a geração falha com
        // um erro pouco descritivo, então checamos antes.
        if (! is_dir($tempDir) && ! mkdir($tempDir, 0775, true) && ! is_dir($tempDir)) {
            throw new RuntimeException("Diretório temporário do mPDF não existe e não pôde ser criado: {$tempDir}");
        }

        if (! is_writable($tempDir)) {
            throw new RuntimeException("Diretório temporário do mPDF não é gravável: {$tempDir}");
        }

        return new Mpdf($this->configuracao['pagina'] + [
            'tempDir' => $tempDir,
            'debug' => $this->configuracao['debug'],
        ]);
    }

}
