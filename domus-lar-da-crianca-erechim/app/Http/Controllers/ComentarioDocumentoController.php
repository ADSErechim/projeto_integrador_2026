<?php

namespace App\Http\Controllers;

use App\Models\ComentarioDocumento;
use App\Models\NotificacaoSistema;
use App\Models\User;
use App\Rules\TextoRicoTamanho;
use App\Support\TextoRico;
use App\Services\AuditRecorder;
use App\Services\ConsultaDocumentos;
use App\Services\FluxoCorrecaoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controla os comentários de revisão feitos pela coordenação nos campos dos documentos.
 *
 * Regras:
 * - Apenas o papel COORDENADOR pode criar/editar comentários ou aprovar resoluções.
 * - Cada campo suporta no máximo 1 comentário ativo (se comentar de novo, atualiza o texto).
 * - O dono do documento é notificado dentro do sistema com link direto para a edição.
 */
class ComentarioDocumentoController extends Controller
{
    public function __construct(
        private readonly FluxoCorrecaoDocumento $fluxo,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /**
     * Salva ou atualiza o comentário do coordenador em um campo específico do documento.
     */
    public function store(Request $request, string $tipo, int $registro): RedirectResponse
    {
        abort_unless(in_array($tipo, ConsultaDocumentos::TIPOS_COM_LEITURA, true), 404);
        abort_unless($request->user()->possuiTipo(User::PAPEL_COORDENADOR), 403);

        $model = $this->fluxo->localizarRegistro($tipo, $registro);
        Gate::authorize('view', $model);

        $dados = $request->validate([
            'campo_chave' => ['required', 'string', 'max:120'],
            'comentario' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(minimo: 3, maximo: 2000)],
        ], [
            'comentario.required' => 'Escreva a orientação ou sugestão de correção.',
            'comentario.min' => 'O comentário deve ter pelo menos 3 caracteres.',
        ]);
        $dados['comentario'] = TextoRico::sanitizar($dados['comentario']);

        // Confirma que a chave enviada realmente pertence a um campo exibido neste documento
        $campoEncontrado = collect($this->fluxo->camposDocumento($tipo, $model))
            ->flatMap(static fn (array $g): array => $g['campos'])
            ->firstWhere('chave', $dados['campo_chave']);

        abort_if($campoEncontrado === null, 422, 'Campo inválido para este documento.');

        $usuario = $request->user();
        $comentario = ComentarioDocumento::query()->updateOrCreate(
            [
                'documento_tipo' => $tipo,
                'documento_id' => $registro,
                'campo_chave' => $dados['campo_chave'],
            ],
            [
                'campo_rotulo' => $campoEncontrado['rotulo'],
                'autor_id' => $usuario->id,
                'comentario' => $dados['comentario'],
                'status' => ComentarioDocumento::STATUS_PENDENTE,
                'resolvido_em' => null,
                'resolvido_por_id' => null,
            ],
        );

        $this->auditoria->recordExternalChange(
            subjectType: $model::class,
            subjectId: $registro,
            event: 'comentario_documento_salvo',
            newValues: [
                'comentario_id' => $comentario->id,
                'campo_chave' => $comentario->campo_chave,
            ],
            userId: $usuario->id,
            category: 'documentos.comentarios.store',
        );

        $acolhidoId = (int) $this->fluxo->acolhidoId($model);
        $autorDocId = $this->fluxo->autorId($model);
        $urlDestino = route('documentos.show', [
            'acolhido' => $acolhidoId,
            'tipo' => $tipo,
            'registro' => $registro,
        ]).'#campo-'.$comentario->campo_chave;

        // Notifica o dono do documento (caso exista e não seja o próprio coordenador)
        if ($autorDocId !== null && $autorDocId !== $usuario->id) {
            $nomeDoc = ConsultaDocumentos::TIPOS[$tipo] ?? $tipo;
            $this->fluxo->notificarUsuario(
                usuarioId: $autorDocId,
                remetenteId: $usuario->id,
                tipo: NotificacaoSistema::TIPO_SUGESTAO_CORRECAO,
                titulo: "Sugestão de correção em {$nomeDoc}",
                mensagem: "A coordenação comentou no campo \"{$comentario->campo_rotulo}\": {$comentario->comentario}",
                urlDestino: $urlDestino,
            );
        }

        return redirect($this->urlRetorno($request, $acolhidoId, $tipo, $registro, $comentario))
            ->with('status', "Comentário registrado no campo \"{$comentario->campo_rotulo}\".");
    }

    /**
     * Permite ao coordenador aprovar a correção realizada pelo dono do documento.
     */
    public function aprovar(Request $request, ComentarioDocumento $comentario): RedirectResponse
    {
        abort_unless($request->user()->possuiTipo(User::PAPEL_COORDENADOR), 403);

        $model = $this->fluxo->localizarRegistro($comentario->documento_tipo, (int) $comentario->documento_id);
        Gate::authorize('view', $model);

        $usuario = $request->user();
        $comentario->update([
            'status' => ComentarioDocumento::STATUS_APROVADO,
            'resolvido_em' => now(),
            'resolvido_por_id' => $usuario->id,
        ]);

        $this->auditoria->recordExternalChange(
            subjectType: $model::class,
            subjectId: (int) $comentario->documento_id,
            event: 'comentario_documento_aprovado',
            newValues: [
                'comentario_id' => $comentario->id,
                'campo_chave' => $comentario->campo_chave,
            ],
            userId: $usuario->id,
            category: 'documentos.comentarios.aprovar',
        );

        $acolhidoId = (int) $this->fluxo->acolhidoId($model);
        $autorDocId = $this->fluxo->autorId($model);
        $urlDestino = route('documentos.show', [
            'acolhido' => $acolhidoId,
            'tipo' => $comentario->documento_tipo,
            'registro' => $comentario->documento_id,
        ]).'#campo-'.$comentario->campo_chave;

        if ($autorDocId !== null && $autorDocId !== $usuario->id) {
            $nomeDoc = ConsultaDocumentos::TIPOS[$comentario->documento_tipo] ?? $comentario->documento_tipo;
            $this->fluxo->notificarUsuario(
                usuarioId: $autorDocId,
                remetenteId: $usuario->id,
                tipo: NotificacaoSistema::TIPO_CORRECAO_APROVADA,
                titulo: "Correção aprovada em {$nomeDoc}",
                mensagem: "A coordenação aprovou a correção do campo \"{$comentario->campo_rotulo}\".",
                urlDestino: $urlDestino,
            );
        }

        return redirect($this->urlRetorno($request, $acolhidoId, $comentario->documento_tipo, (int) $comentario->documento_id, $comentario))
            ->with('status', "Resolução do campo \"{$comentario->campo_rotulo}\" aprovada.");
    }

    /**
     * Volta à tela de leitura no campo comentado, mantendo os filtros da busca
     * de onde o coordenador veio. A URL da notificação, que vai para outra
     * pessoa, é montada à parte e sem esses filtros.
     */
    private function urlRetorno(Request $request, int $acolhidoId, string $tipo, int $registro, ComentarioDocumento $comentario): string
    {
        return route('documentos.show', [
            'acolhido' => $acolhidoId,
            'tipo' => $tipo,
            'registro' => $registro,
        ] + ConsultaDocumentosController::parametrosBusca((array) $request->query('busca', []))).'#campo-'.$comentario->campo_chave;
    }
}
