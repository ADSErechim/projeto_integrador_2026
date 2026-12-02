<?php

namespace App\Services;

/**
 * Exporta o relatório da coordenação em PDF ou planilha (CSV).
 *
 * Recebe o mesmo array que a tela recebe de RelatorioGerencial::gerar(): os
 * três formatos mostram exatamente os mesmos números, calculados uma vez.
 *
 * O relatório é gerado na hora e não entra no acervo de DocumentoGerado: não
 * é documento de registro de um acolhido, e sim um retrato de indicadores que
 * muda a cada consulta.
 */
class ExportacaoRelatorio
{
    public function __construct(private readonly GeradorDocumento $gerador)
    {
    }

    /**
     * @param  array<string, mixed>  $relatorio
     */
    public function pdf(array $relatorio): string
    {
        $periodo = self::descricaoPeriodo($relatorio['periodo']);

        return $this->gerador->gerar('documentos.relatorio-gerencial', [
            'relatorio' => $relatorio,
            'descricaoPeriodo' => $periodo,
            'instituicao' => config('documentos.instituicao'),
        ], [
            'titulo' => 'Relatório Gerencial — '.$periodo,
            'titulo_cabecalho' => 'RELATÓRIO GERENCIAL',
            'referencia' => $periodo,
            'rodape' => 'Relatório Gerencial — '.$periodo,
        ]);
    }

    /**
     * Planilha em CSV no formato que o Excel em português abre direto: ponto
     * e vírgula como separador, vírgula decimal e BOM de UTF-8 — sem o BOM, o
     * Excel lê os acentos como Latin-1.
     *
     * Uma planilha só, em blocos com título e linha em branco entre eles: é o
     * formato mais simples de copiar para outra planilha ou para um ofício.
     *
     * @param  array<string, mixed>  $relatorio
     */
    public function csv(array $relatorio): string
    {
        $linhas = [
            ['Relatório Gerencial', config('documentos.instituicao.razao_social')],
            ['Período', self::descricaoPeriodo($relatorio['periodo'])],
            ['Emitido em', now()->format('d/m/Y H:i')],
            [],
            ['Indicador', 'Valor'],
            [$relatorio['periodo']['retrato'] ? 'Acolhidos hoje' : 'Acolhidos no período', $relatorio['acolhidos']],
            [$relatorio['periodo']['retrato'] ? 'Egressos (todos os registrados)' : 'Egressos no período', $relatorio['egressos']],
            ['Permanência média dos egressos', RelatorioGerencial::duracao($relatorio['permanencia']['egressos']['media'])],
            ['Permanência média de quem segue acolhido', RelatorioGerencial::duracao($relatorio['permanencia']['atuais']['media'])],
            [$relatorio['funcionarios']['somenteAtivos'] ? 'Funcionários ativos' : 'Funcionários (ativos e inativos)', $relatorio['funcionarios']['total']],
        ];

        foreach ($this->distribuicoes($relatorio) as [$titulo, $coluna, $dados, $total]) {
            $linhas[] = [];
            $linhas[] = [$titulo];
            $linhas[] = [$coluna, 'Quantidade', '%'];
            foreach ($dados as $rotulo => $quantidade) {
                // Como na tela: "Não informado" zerado é ruído.
                if ($rotulo === RelatorioGerencial::NAO_INFORMADO && $quantidade === 0) {
                    continue;
                }
                $linhas[] = [$rotulo, $quantidade, self::percentual($quantidade, $total)];
            }
            $linhas[] = ['Total', $total, $total > 0 ? '100%' : '—'];
        }

        $linhas[] = [];
        $linhas[] = ['Funcionários por função'];
        $linhas[] = ['Função', 'Ativos', 'Inativos'];
        foreach ($relatorio['funcionarios']['porFuncao'] as $funcao => $contagem) {
            $linhas[] = [$funcao, $contagem['ativos'], $contagem['inativos']];
        }

        $saida = fopen('php://temp', 'r+');
        fwrite($saida, "\u{FEFF}");
        foreach ($linhas as $linha) {
            fputcsv($saida, $linha, ';', '"', '');
        }
        rewind($saida);
        $conteudo = stream_get_contents($saida);
        fclose($saida);

        return $conteudo;
    }

    /**
     * As tabelas de distribuição, na ordem da tela: título, rótulo da
     * coluna, contagem e o total sobre o qual o percentual é calculado.
     *
     * @param  array<string, mixed>  $relatorio
     * @return array<int, array{0: string, 1: string, 2: array<string, int>, 3: int}>
     */
    public function distribuicoes(array $relatorio): array
    {
        return [
            ['Acolhidos por faixa etária', 'Faixa etária', $relatorio['faixasEtarias'], $relatorio['acolhidos']],
            ['Acolhidos por sexo', 'Sexo', $relatorio['sexos'], $relatorio['acolhidos']],
            ['Acolhidos por órgão de origem', 'Órgão de origem', $relatorio['orgaosOrigem'], $relatorio['acolhidos']],
            ['Acolhidos por situação jurídica', 'Situação jurídica', $relatorio['situacoesJuridicas'], $relatorio['acolhidos']],
            ['Egressos por motivo de saída', 'Motivo de saída', $relatorio['motivosSaida'], $relatorio['egressos']],
        ];
    }

    /**
     * "Situação em 28/11/2026", "De 01/01/2025 a 31/12/2025" ou "Até 31/12/2024".
     *
     * @param  array{inicio: ?\DateTimeInterface, fim: \DateTimeInterface, retrato: bool}  $periodo
     */
    public static function descricaoPeriodo(array $periodo): string
    {
        $data = static fn (\DateTimeInterface $valor): string => $valor->format('d/m/Y');

        return match (true) {
            $periodo['retrato'] => 'Situação em '.$data($periodo['fim']),
            $periodo['inicio'] === null => 'Até '.$data($periodo['fim']),
            default => 'De '.$data($periodo['inicio']).' a '.$data($periodo['fim']),
        };
    }

    /** Percentual com vírgula decimal ("12,5%"); "—" quando o total é zero. */
    public static function percentual(int $parte, int $total): string
    {
        return $total === 0 ? '—' : number_format($parte / $total * 100, 1, ',', '.').'%';
    }
}
