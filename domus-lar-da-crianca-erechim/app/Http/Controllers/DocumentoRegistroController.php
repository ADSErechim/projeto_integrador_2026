<?php

namespace App\Http\Controllers;

use App\Models\ComentarioDocumento;
use App\Models\Egresso;
use App\Models\NotificacaoSistema;
use App\Models\User;
use App\Services\ConsultaDocumentos;
use App\Services\FluxoCorrecaoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador responsável por visualizar e editar os documentos do sistema.
 *
 * - Qualquer usuário autorizado pela Policy pode visualizar o documento.
 * - O COORDENADOR pode deixar comentários por campo sugerindo correções.
 * - Apenas o dono do documento (quem o criou) pode editar os campos e salvar.
 */
class DocumentoRegistroController extends Controller
{
    public function __construct(
        private readonly FluxoCorrecaoDocumento $fluxo,
    ) {
    }

    /**
     * Tela de leitura do documento, com os comentários da coordenação e, para o
     * autor, o modo de edição.
     *
     * O acolhido da URL precisa ser o dono do registro: trocar só o id do
     * registro não abre o documento de outra criança.
     */
    public function show(Request $request, int $acolhido, string $tipo, int $registro): View
    {
        abort_unless($this->possuiTela($tipo), 404);

        $model = $this->fluxo->localizarRegistro($tipo, $registro);
        // Impede abrir um registro válido usando o identificador de outro acolhido na URL.
        abort_unless((int) $this->fluxo->acolhidoId($model) === $acolhido, 404);
        Gate::authorize('view', $model);
        if ($model instanceof Egresso && $model->fichaDocumentos !== null) {
            Gate::authorize('view', $model->fichaDocumentos);
        }

        $usuario = $request->user();
        $podeEditar = config('documentos.atualizacao_habilitada', true)
            && Gate::allows('update', $model)
            && (! ($model instanceof Egresso && $model->fichaDocumentos !== null) || Gate::allows('update', $model->fichaDocumentos));

        $podeComentar = $usuario !== null && $usuario->possuiTipo(User::PAPEL_COORDENADOR);

        // Carrega os comentários salvos para este documento, indexados pela chave do campo
        $comentariosPorCampo = collect();
        if (Schema::hasTable('comentario_documento')) {
            $comentariosPorCampo = ComentarioDocumento::query()
                ->with(['autor', 'resolvidoPor'])
                ->where('documento_tipo', $tipo)
                ->where('documento_id', $registro)
                ->get()
                ->keyBy('campo_chave');
        }

        return view($this->viewFor($tipo), [
            'readOnly' => true,
            'readOnlyTitle' => ConsultaDocumentos::TIPOS[$tipo],
            'readOnlyGroups' => $this->fluxo->camposDocumento($tipo, $model),
            'readOnlyVoltar' => $this->urlRetorno($request),
            // Repassados aos formulários de edição e comentário, para que o
            // "Voltar" ainda leve à busca filtrada depois de salvar.
            'parametrosBusca' => $this->parametrosBusca($request),
            'documentoTipo' => $tipo,
            'documentoRegistroId' => $registro,
            'acolhidoId' => $acolhido,
            'podeEditar' => $podeEditar,
            'podeComentar' => $podeComentar,
            'comentariosPorCampo' => $comentariosPorCampo,
        ]);
    }

    /**
     * Salva as alterações feitas pelo dono do documento.
     *
     * Quando o documento possui comentários pendentes da coordenação e o autor
     * altera esses campos (ou salva a revisão), os comentários passam para
     * CORRIGIDO e o coordenador recebe uma notificação para aprovar a resolução.
     */
    public function update(Request $request, string $tipo, int $registro): RedirectResponse
    {
        abort_unless($this->possuiTela($tipo), 404);

        $model = $this->fluxo->localizarRegistro($tipo, $registro);
        Gate::authorize('update', $model);
        if ($model instanceof Egresso && $model->fichaDocumentos !== null) {
            Gate::authorize('update', $model->fichaDocumentos);
        }

        abort_unless(config('documentos.atualizacao_habilitada', true), 403, 'A atualização de documentos está desabilitada.');

        $usuario = $request->user();
        $camposAlterados = $this->fluxo->atualizarDocumento($tipo, $model, $request->all(), $usuario);

        $acolhidoId = (int) $this->fluxo->acolhidoId($model);

        if ($camposAlterados !== []) {
            $this->fluxo->invalidarVersoesPdf($tipo, $registro);

            // Atualiza para CORRIGIDO os comentários pendentes dos campos alterados
            // e avisa o coordenador responsável para que ele possa aprovar.
            $comentariosPendentes = Schema::hasTable('comentario_documento')
                ? ComentarioDocumento::query()
                    ->where('documento_tipo', $tipo)
                    ->where('documento_id', $registro)
                    ->where('status', ComentarioDocumento::STATUS_PENDENTE)
                    ->whereIn('campo_chave', $camposAlterados)
                    ->get()
                : collect();

            $coordenadoresParaNotificar = [];
            foreach ($comentariosPendentes as $comentario) {
                $comentario->update(['status' => ComentarioDocumento::STATUS_CORRIGIDO]);
                $coordenadoresParaNotificar[$comentario->autor_id][] = $comentario->campo_rotulo;
            }

            $nomeDoc = ConsultaDocumentos::TIPOS[$tipo] ?? $tipo;
            $urlDoc = route('documentos.show', [
                'acolhido' => $acolhidoId,
                'tipo' => $tipo,
                'registro' => $registro,
            ]);

            foreach ($coordenadoresParaNotificar as $coordenadorId => $rotulos) {
                $listaCampos = implode(', ', $rotulos);
                $this->fluxo->notificarUsuario(
                    usuarioId: (int) $coordenadorId,
                    remetenteId: $usuario->id,
                    tipo: NotificacaoSistema::TIPO_CORRECAO_ENVIADA,
                    titulo: "Correção realizada em {$nomeDoc}",
                    mensagem: "{$usuario->nome} alterou o(s) campo(s): {$listaCampos}. Clique para revisar e aprovar.",
                    urlDestino: $urlDoc,
                );
            }
        }

        $mensagem = $camposAlterados === []
            ? 'Nenhuma alteração foi identificada no documento.'
            : 'Documento atualizado com sucesso! A versão oficial em PDF será regenerada no próximo download.';

        return redirect()
            ->route('documentos.show', ['acolhido' => $acolhidoId, 'tipo' => $tipo, 'registro' => $registro] + $this->parametrosBusca($request))
            ->with('status', $mensagem);
    }

    /**
     * Reconstrói a consulta de onde o usuário veio, para que "Voltar" devolva
     * a lista de resultados filtrada, e não um formulário de busca em branco.
     */
    private function urlRetorno(Request $request): string
    {
        $rota = $request->query('origem') === 'exportar' ? 'exportar-documento' : 'buscar-documento';
        $filtros = $this->parametrosBusca($request)['busca'] ?? [];

        return $filtros === [] ? route($rota) : route("{$rota}.consultar", $filtros);
    }

    /** @return array{busca?: array<string, string>} */
    private function parametrosBusca(Request $request): array
    {
        return ConsultaDocumentosController::parametrosBusca((array) $request->query('busca', []));
    }

    private function possuiTela(string $tipo): bool
    {
        return in_array($tipo, ConsultaDocumentos::TIPOS_COM_LEITURA, true);
    }

    private function viewFor(string $tipo): string
    {
        return match ($tipo) {
            'acolhimento' => 'acolhimento',
            'visita' => 'visita',
            'egresso' => 'egresso',
            'acompanhamento_psicologico' => 'acompanhamento_psicologico',
        };
    }
}
