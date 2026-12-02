{{--
    Tela unificada de visualização, revisão (comentários da coordenação) e edição de documentos.

    Regras de negócio aplicadas:
    - Exibe apenas campos que possuíam dados preenchidos no cadastro original.
    - Comentários da coordenação são exclusivos da interface web (classe d-print-none garante que nunca saem em impressão/PDF).
    - Apenas o dono do documento pode editar os campos; campos sem comentário pedem confirmação via modal antes da alteração.
--}}
@php
    $podeEditar = $podeEditar ?? false;
    $podeComentar = $podeComentar ?? false;
    $comentariosPorCampo = $comentariosPorCampo ?? collect();
    $pendentesCount = $comentariosPorCampo->where('status', \App\Models\ComentarioDocumento::STATUS_PENDENTE)->count();
    $corrigidosCount = $comentariosPorCampo->where('status', \App\Models\ComentarioDocumento::STATUS_CORRIGIDO)->count();
@endphp

<div class="container-fluid px-4 px-xl-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1">{{ $readOnlyTitle }}</h3>
            @if ($podeEditar)
                <span class="badge text-bg-primary">Modo Edição (Autor do Documento)</span>
            @elseif ($podeComentar)
                <span class="badge text-bg-warning text-dark">Modo Revisão (Coordenação)</span>
            @else
                <span class="badge text-bg-secondary">Somente leitura</span>
            @endif
        </div>
        <a href="{{ $readOnlyVoltar ?? route('buscar-documento') }}" class="btn btn-outline-secondary btn-sm flex-shrink-0 d-print-none">
            Voltar aos resultados
        </a>
    </div>

    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show d-print-none" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if ($errors->any())
        @include('partials.erros-validacao')
    @endif

    {{-- Avisos resumidos do fluxo de revisão (ocultos em impressão) --}}
    @if ($podeEditar && $pendentesCount > 0)
        <div class="alert alert-warning border-warning d-flex align-items-center gap-2 d-print-none" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                <strong>Atenção:</strong> A coordenação deixou <strong>{{ $pendentesCount }}</strong> sugestão(ões) de correção neste documento. Os campos destacados em amarelo possuem orientações abaixo.
            </div>
        </div>
    @endif

    @if ($podeComentar && $corrigidosCount > 0)
        <div class="alert alert-info border-info d-flex align-items-center gap-2 d-print-none" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>
                <strong>Revisão pendente de aprovação:</strong> O autor corrigiu <strong>{{ $corrigidosCount }}</strong> campo(s) comentado(s). Confira as alterações abaixo e clique em <strong>Aprovar resolução</strong>.
            </div>
        </div>
    @endif

    @if ($podeEditar)
        <form id="form-edicao-documento" method="POST" action="{{ route('documentos.update', ['tipo' => $documentoTipo, 'registro' => $documentoRegistroId] + ($parametrosBusca ?? [])) }}" novalidate>
            @csrf
            @method('PUT')
    @endif

    @foreach ($readOnlyGroups as $grupo)
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom pt-3 pb-3">
                <h5 class="fw-bold text-dark mb-0">{{ $grupo['titulo'] }}</h5>
            </div>
            <div class="card-body p-4">
                @if ($grupo['campos'] === [])
                    <p class="text-muted small mb-0">Não registrado neste documento.</p>
                @endif
                <div class="row g-3">
                    @foreach ($grupo['campos'] as $campo)
                        @php
                            $chave = $campo['chave'];
                            $tipoCampo = $campo['tipo'] ?? 'text';
                            $ehTextoLongo = $tipoCampo === 'textarea';
                            $editavel = $podeEditar && ($campo['editavel'] ?? false);
                            $comentario = $comentariosPorCampo->get($chave);
                            $temComentarioPendente = $comentario !== null && $comentario->estaPendente();
                            $valorAtual = old($chave, $campo['valor'] ?? '');
                            $valorTextoRico = \App\Support\TextoRico::paraEdicao($valorAtual);
                            $maximoTextoRico = in_array($chave, [
                                'situacaoJuridica', 'motivoAcolhimento', 'condicoesAcolhimento',
                                'contatosMundoExterno', 'vestimenta', 'objetivoVisita',
                                'egresso_doc_outros_texto_livre', 'tema',
                            ], true) ? 2000 : null;
                            $minimoTextoRico = in_array($chave, ['anotacoes', 'relato'], true) ? 20 : null;
                        @endphp

                        <div id="campo-{{ $chave }}" class="{{ $ehTextoLongo ? 'col-12 col-xxl-8' : 'col-md-6 col-xl-4 col-xxl-3' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                <label class="form-label fw-medium small mb-0" for="input-{{ $chave }}" id="rotulo-{{ $chave }}">
                                    {{ $campo['rotulo'] }}
                                    @if ($temComentarioPendente)
                                        <span class="badge text-bg-warning ms-1 d-print-none">Correção sugerida</span>
                                    @endif
                                </label>

                                @if ($podeComentar)
                                    <button
                                        type="button"
                                        class="btn btn-link btn-sm p-0 text-decoration-none d-print-none btn-abrir-comentario"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalComentarioCoordenador"
                                        data-campo-chave="{{ $chave }}"
                                        data-campo-rotulo="{{ $campo['rotulo'] }}"
                                        data-comentario-atual="{{ $comentario?->comentario ?? '' }}"
                                        title="{{ $comentario ? 'Editar comentário neste campo' : 'Adicionar sugestão de correção' }}"
                                    >
                                        <i class="bi {{ $comentario ? 'bi-chat-square-text-fill text-warning' : 'bi-chat-square-text text-secondary' }}"></i>
                                        <span class="small">{{ $comentario ? 'Editar comentário' : 'Comentar' }}</span>
                                    </button>
                                @endif
                            </div>

                            @if ($editavel)
                                @php
                                    $classeBorda = $temComentarioPendente ? 'border-warning border-2' : '';
                                    $atributosSemComentario = $temComentarioPendente ? '' : 'data-sem-comentario="1"';
                                @endphp

                                @if ($ehTextoLongo)
                                    <div class="rich-text-field {{ $classeBorda }}">
                                        <div
                                            id="input-{{ $chave }}"
                                            class="rich-text-editor"
                                            data-rich-text-editor
                                            data-rich-text-rows="5"
                                            data-placeholder="Digite o texto..."
                                        ></div>
                                        <textarea
                                            id="input-{{ $chave }}-source"
                                            name="{{ $chave }}"
                                            class="form-control rich-text-source-fallback campo-editavel"
                                            rows="5"
                                            data-rich-text-source
                                            data-rich-text-required
                                            aria-labelledby="rotulo-{{ $chave }}"
                                            data-rich-text-initial="{{ $valorTextoRico }}"
                                            data-valor-original="{{ $valorTextoRico }}"
                                            @if ($maximoTextoRico !== null) data-max-texto="{{ $maximoTextoRico }}" @endif
                                            @if ($minimoTextoRico !== null) data-min-texto="{{ $minimoTextoRico }}" @endif
                                            {!! $atributosSemComentario !!}
                                        >{{ \App\Support\TextoRico::textoPlano($valorAtual) }}</textarea>
                                        <div class="form-text d-print-none">A formatação aplicada será mantida no documento impresso.</div>
                                    </div>
                                @elseif (($tipoCampo === 'select' || $tipoCampo === 'boolean') && is_array($campo['opcoes'] ?? null))
                                    <select
                                        id="input-{{ $chave }}"
                                        name="{{ $chave }}"
                                        class="form-select campo-editavel {{ $classeBorda }}"
                                        data-valor-original="{{ $campo['valor'] ?? '' }}"
                                        {!! $atributosSemComentario !!}
                                    >
                                        @foreach ($campo['opcoes'] as $opValor => $opRotulo)
                                            <option value="{{ $opValor }}" @selected((string) $valorAtual === (string) $opValor)>{{ $opRotulo }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input
                                        id="input-{{ $chave }}"
                                        name="{{ $chave }}"
                                        class="form-control campo-editavel {{ $classeBorda }}"
                                        type="{{ in_array($tipoCampo, ['date', 'time', 'number'], true) ? $tipoCampo : 'text' }}"
                                        @if ($tipoCampo === 'number') step="any" @endif
                                        value="{{ $valorAtual }}"
                                        data-valor-original="{{ $campo['valor'] ?? '' }}"
                                        {!! $atributosSemComentario !!}
                                    >
                                @endif
                            @else
                                @if ($ehTextoLongo)
                                    <div class="rich-text-preview form-control bg-light" role="textbox" aria-readonly="true" aria-labelledby="rotulo-{{ $chave }}">
                                        {!! \App\Support\TextoRico::paraEdicao($campo['valor_exibicao'] ?? '') !!}
                                    </div>
                                @else
                                    {{-- Mesmo id do modo de edição: é para ele que o rótulo aponta. --}}
                                    <input
                                        id="input-{{ $chave }}"
                                        class="form-control bg-light"
                                        type="{{ in_array($tipoCampo, ['date', 'time'], true) ? $tipoCampo : 'text' }}"
                                        value="{{ $campo['valor_exibicao'] ?? '' }}"
                                        readonly
                                    >
                                @endif
                            @endif

                            {{-- Comentário da coordenação: visível apenas na UI (nunca impresso em PDF) --}}
                            @if ($comentario !== null)
                                @php
                                    $classeCard = match ($comentario->status) {
                                        \App\Models\ComentarioDocumento::STATUS_APROVADO => 'border-success bg-success-subtle',
                                        \App\Models\ComentarioDocumento::STATUS_CORRIGIDO => 'border-info bg-info-subtle',
                                        default => 'border-warning bg-warning-subtle',
                                    };
                                    $rotuloStatus = match ($comentario->status) {
                                        \App\Models\ComentarioDocumento::STATUS_APROVADO => 'Aprovado',
                                        \App\Models\ComentarioDocumento::STATUS_CORRIGIDO => 'Corrigido — aguarda aprovação',
                                        default => 'Pendente de correção',
                                    };
                                    $badgeStatus = match ($comentario->status) {
                                        \App\Models\ComentarioDocumento::STATUS_APROVADO => 'text-bg-success',
                                        \App\Models\ComentarioDocumento::STATUS_CORRIGIDO => 'text-bg-info',
                                        default => 'text-bg-warning',
                                    };
                                @endphp
                                <div class="mt-2 p-2 rounded border {{ $classeCard }} small d-print-none">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-semibold text-dark">
                                            <i class="bi bi-person-badge me-1"></i>{{ $comentario->autor?->nome ?? 'Coordenação' }}
                                        </span>
                                        <span class="badge {{ $badgeStatus }}">{{ $rotuloStatus }}</span>
                                    </div>
                                    <div class="text-dark mb-1">
                                        {!! \App\Support\TextoRico::paraEdicao($comentario->comentario) !!}
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <span class="text-muted" style="font-size: 0.72rem;">
                                            Atualizado em {{ $comentario->updated_at?->format('d/m/Y H:i') }}
                                        </span>
                                        @if ($podeComentar && $comentario->foiCorrigido())
                                            <button
                                                type="submit"
                                                form="form-aprovar-comentario-{{ $comentario->id }}"
                                                class="btn btn-success btn-sm py-0 px-2"
                                                style="font-size: 0.75rem;"
                                            >
                                                <i class="bi bi-check2-circle me-1"></i>Aprovar resolução
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach

    @if ($podeEditar)
            <div class="d-flex justify-content-end gap-2 mb-4 d-print-none">
                <a href="{{ $readOnlyVoltar ?? route('buscar-documento') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-success fw-bold shadow-sm">
                    <i class="bi bi-save me-1"></i>Salvar Alterações
                </button>
            </div>
        </form>
    @endif
</div>

{{-- Formulários externos de aprovação (evita aninhar <form> dentro do formulário de edição) --}}
@if ($podeComentar)
    @foreach ($comentariosPorCampo as $comentario)
        @if ($comentario->foiCorrigido())
            <form
                id="form-aprovar-comentario-{{ $comentario->id }}"
                method="POST"
                action="{{ route('documentos.comentarios.aprovar', ['comentario' => $comentario] + ($parametrosBusca ?? [])) }}"
                class="d-none"
            >
                @csrf
                @method('PATCH')
            </form>
        @endif
    @endforeach

    {{-- Modal para o coordenador inserir ou editar comentário de um campo --}}
    <div class="modal fade d-print-none" id="modalComentarioCoordenador" tabindex="-1" aria-labelledby="modalComentarioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('documentos.comentarios.store', ['tipo' => $documentoTipo, 'registro' => $documentoRegistroId] + ($parametrosBusca ?? [])) }}" class="modal-content">
                @csrf
                <input type="hidden" name="campo_chave" id="modal-campo-chave">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalComentarioLabel">Sugestão de Correção</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">
                        Campo selecionado: <strong id="modal-campo-rotulo" class="text-dark"></strong>
                    </p>
                    <label for="modal-comentario-texto-source" class="form-label fw-medium small">Orientação / Correção para o autor</label>
                    <x-rich-text-editor
                        id="modal-comentario-texto"
                        name="comentario"
                        rows="4"
                        placeholder="Descreva a correção jurídica ou técnica necessária neste campo..."
                        min-text="3"
                        max-text="2000"
                        required
                    />
                    <div class="form-text">Este comentário é visível apenas no sistema e nunca será impresso no PDF.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning fw-semibold btn-sm">Salvar Comentário</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Modal de confirmação para alteração de campo sem comentário --}}
@if ($podeEditar)
    <div class="modal fade d-print-none" id="modalConfirmarCampoSemComentario" tabindex="-1" aria-labelledby="modalConfirmarCampoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalConfirmarCampoLabel">Confirmar alteração</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Você tem certeza que deseja alterar esse campo?</p>
                    <p class="small text-muted mt-2 mb-0">Este campo não possui sugestão de correção da coordenação.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-cancelar-alteracao-campo" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn-confirmar-alteracao-campo">Sim, alterar campo</button>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Preenche os dados do campo selecionado ao abrir o modal de comentário da coordenação
    const botoesComentario = document.querySelectorAll('.btn-abrir-comentario');
    const inputChave = document.getElementById('modal-campo-chave');
    const labelRotulo = document.getElementById('modal-campo-rotulo');
    const inputTexto = document.querySelector('[name="comentario"][data-rich-text-source]');

    botoesComentario.forEach(function (botao) {
        botao.addEventListener('click', function () {
            if (inputChave) inputChave.value = botao.dataset.campoChave || '';
            if (labelRotulo) labelRotulo.textContent = botao.dataset.campoRotulo || '';
            if (inputTexto) {
                inputTexto.value = botao.dataset.comentarioAtual || '';
                inputTexto.dispatchEvent(new Event('restore-rich-text'));
            }
        });
    });

    // Controle do modal de confirmação para campos sem comentário da coordenação
    const modalEl = document.getElementById('modalConfirmarCampoSemComentario');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = new bootstrap.Modal(modalEl);
        let campoPendenteConfirmacao = null;
        let confirmadoNestaAbertura = false;

        document.querySelectorAll('.campo-editavel[data-sem-comentario="1"]').forEach(function (campo) {
            campo.addEventListener('change', function () {
                if (campo.dataset.confirmado === '1') {
                    return;
                }
                campoPendenteConfirmacao = campo;
                confirmadoNestaAbertura = false;
                modal.show();
            });
        });

        document.getElementById('btn-confirmar-alteracao-campo')?.addEventListener('click', function () {
            if (campoPendenteConfirmacao) {
                campoPendenteConfirmacao.dataset.confirmado = '1';
                confirmadoNestaAbertura = true;
            }
            modal.hide();
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            // Se o usuário fechou ou clicou em Cancelar, restaura o valor original do campo
            if (campoPendenteConfirmacao && !confirmadoNestaAbertura) {
                campoPendenteConfirmacao.value = campoPendenteConfirmacao.dataset.valorOriginal || '';
                campoPendenteConfirmacao.dispatchEvent(new Event('restore-rich-text'));
            }
            campoPendenteConfirmacao = null;
        });
    }
});
</script>
