<?php

namespace App\Http\Controllers;

use App\Services\ConsultaDocumentos as ConsultaDocumentosService;
use App\Support\Cpf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Telas de busca e de exportação de documentos de um acolhido.
 *
 * As duas partem do CPF e compartilham filtros e consulta; mudam o que se faz
 * com o resultado: ler na tela ou montar o dossiê em ZIP.
 */
class ConsultaDocumentosController extends Controller
{
    /**
     * Filtros aceitos pelas duas telas, na ordem em que aparecem na URL.
     *
     * DocumentoRegistroController usa a mesma lista para refazer a consulta
     * no "Voltar" da tela de leitura.
     */
    public const FILTROS = ['cpf', 'tipo', 'data_inicio', 'data_fim'];

    /**
     * Filtros da busca de origem, prontos para seguirem na URL da tela de
     * leitura e de volta: ['busca' => [...]], ou [] sem filtros.
     *
     * Viajam agrupados em busca[...], e não soltos, porque o filtro "tipo"
     * colidiria com o parâmetro {tipo} da rota de leitura e se perderia no
     * caminho. Só valores de texto das chaves de FILTROS passam.
     *
     * @param  array<string, mixed>  $filtros
     * @return array{busca?: array<string, string>}
     */
    public static function parametrosBusca(array $filtros): array
    {
        $filtros = array_filter(
            Arr::only($filtros, self::FILTROS),
            static fn ($valor): bool => is_string($valor) && $valor !== '',
        );

        return $filtros === [] ? [] : ['busca' => $filtros];
    }

    /** Busca para leitura: lista os documentos que o usuário pode ver. */
    public function buscar(Request $request, ConsultaDocumentosService $consulta): View|RedirectResponse
    {
        $resultados = $this->consultar($request, $consulta);
        if ($resultados instanceof RedirectResponse) {
            return $resultados;
        }

        // A busca não autoriza acesso: cada resultado é filtrado pela Policy do próprio modelo.
        $resultados = $resultados->filter(static fn (array $resultado): bool => Gate::allows('view', $resultado['registro']))->values();

        return view('buscar_documento', [
            'resultados' => $resultados,
            'tiposDocumento' => ConsultaDocumentosService::tiposFiltro(),
            'consultaRealizada' => true,
        ]);
    }

    /** Busca para exportação: lista o que pode ser baixado ou entrar no dossiê. */
    public function exportar(Request $request, ConsultaDocumentosService $consulta): View|RedirectResponse
    {
        $resultados = $this->consultar($request, $consulta);
        if ($resultados instanceof RedirectResponse) {
            return $resultados;
        }

        // A tela cobre todos os tipos que a instituição guarda, e não apenas
        // os que têm template PDF: um documento digitalizado é exportável
        // mesmo quando o sistema não sabe emiti-lo.
        //
        // O que não entra é o registro sem arquivo — tipo que o esquema
        // modela, mas para o qual ninguém digitalizou nada. Ele não é um
        // documento que a instituição mantém, e listá-lo só ofereceria uma
        // linha que o dossiê descartaria depois.
        //
        // A autorização é a mesma aplicada na consulta em tela, documento a
        // documento.
        $resultados = $resultados
            ->filter(static fn (array $resultado): bool => $resultado['exportavel'] && Gate::allows('view', $resultado['registro']))
            ->values();

        return view('exportar_documento', [
            'resultados' => $resultados,
            'tiposDocumento' => ConsultaDocumentosService::tiposFiltro(),
            'consultaRealizada' => true,
        ]);
    }

    /**
     * Validação e consulta comuns às duas telas.
     *
     * O tipo é opcional nas duas: na exportação o propósito é montar o dossiê
     * do egresso, que atravessa tipos.
     *
     * @return Collection<int, array<string, mixed>>|RedirectResponse
     */
    private function consultar(Request $request, ConsultaDocumentosService $consulta): Collection|RedirectResponse
    {
        $dados = $request->validate([
            'cpf' => ['required', 'string'],
            'tipo' => ['nullable', 'string', 'in:'.implode(',', array_keys(ConsultaDocumentosService::tiposFiltro()))],
            // Cada ponta do período é opcional. A comparação entre as duas só
            // se aplica quando ambas vêm preenchidas: com a inicial vazia,
            // after_or_equal compararia contra nada e recusaria a final.
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => array_merge(['nullable', 'date'], $request->filled('data_inicio') ? ['after_or_equal:data_inicio'] : []),
        ], [
            'cpf.required' => 'Informe o CPF do acolhido.',
            'tipo.in' => 'Selecione um tipo de documento válido.',
            'data_inicio.date' => 'Informe uma data inicial válida.',
            'data_fim.date' => 'Informe uma data final válida.',
            'data_fim.after_or_equal' => 'A data final não pode ser anterior à inicial.',
        ]);

        $cpf = Cpf::normalizar($dados['cpf']);
        if (! Cpf::ehValido($cpf)) {
            return back()->withErrors(['cpf' => 'Informe um CPF válido.'])->withInput();
        }

        return $consulta->buscar(
            $cpf,
            tipo: $dados['tipo'] ?? null,
            de: $dados['data_inicio'] ?? null,
            ate: $dados['data_fim'] ?? null,
            tiposPadrao: ConsultaDocumentosService::BUSCAR_TIPOS,
        );
    }
}
