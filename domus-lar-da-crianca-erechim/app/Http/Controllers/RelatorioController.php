<?php

namespace App\Http\Controllers;

use App\Services\AuditRecorder;
use App\Services\ExportacaoRelatorio;
use App\Services\RelatorioGerencial;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Relatórios da coordenação: indicadores em tabela, sem gráficos.
 *
 * Restrito à coordenação pela rota e, de novo, aqui pelo Gate: os números
 * agregam todo o acervo — inclusive o que outras áreas não leem
 * individualmente —, e a rota não deve ser a única barreira.
 */
class RelatorioController extends Controller
{
    public function __construct(
        private readonly RelatorioGerencial $relatorio,
        private readonly ExportacaoRelatorio $exportacao,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /** Tela de indicadores, com os filtros de período e de equipe. */
    public function index(Request $request): View
    {
        Gate::authorize('ver-relatorios');

        $relatorio = $this->gerar($request);

        return view('relatorios', [
            'relatorio' => $relatorio,
            'descricaoPeriodo' => ExportacaoRelatorio::descricaoPeriodo($relatorio['periodo']),
            'distribuicoes' => $this->exportacao->distribuicoes($relatorio),
        ]);
    }

    /**
     * Exporta o relatório com os mesmos filtros da tela.
     */
    public function exportar(Request $request, string $formato): Response
    {
        Gate::authorize('ver-relatorios');
        abort_unless(in_array($formato, ['pdf', 'csv'], true), 404);

        $relatorio = $this->gerar($request);
        $nome = 'relatorio-gerencial-'.now()->format('Y-m-d');

        // Os números são agregados, sem nome de criança, mas saem da
        // instituição num arquivo: quem exportou e com que filtros fica
        // registrado, como nas demais exportações.
        $this->auditoria->recordExternalChange(
            subjectType: 'relatorio_gerencial',
            subjectId: null,
            event: 'relatorio_exportado',
            newValues: ['formato' => $formato] + $request->only(['data_inicio', 'data_fim', 'funcionarios']),
            category: 'exportacao',
        );

        return $formato === 'pdf'
            ? response($this->exportacao->pdf($relatorio), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$nome.'.pdf"',
            ])
            : response($this->exportacao->csv($relatorio), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$nome.'.csv"',
            ]);
    }

    /** @return array<string, mixed> */
    private function gerar(Request $request): array
    {
        $dados = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            // Mesma regra da busca: a comparação só vale com as duas pontas.
            'data_fim' => array_merge(['nullable', 'date'], $request->filled('data_inicio') ? ['after_or_equal:data_inicio'] : []),
            'funcionarios' => ['nullable', 'in:ativos,todos'],
        ], [
            'data_fim.after_or_equal' => 'A data final não pode ser anterior à inicial.',
        ]);

        return $this->relatorio->gerar(
            isset($dados['data_inicio']) ? CarbonImmutable::parse($dados['data_inicio']) : null,
            isset($dados['data_fim']) ? CarbonImmutable::parse($dados['data_fim']) : null,
            ($dados['funcionarios'] ?? 'ativos') === 'ativos',
        );
    }
}
