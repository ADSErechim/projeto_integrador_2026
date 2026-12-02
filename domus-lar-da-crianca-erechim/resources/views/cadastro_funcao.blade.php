<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Cadastrar Colaborador - Domus</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('partials.acessibilidade-inicial')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>

<body>
    <header class="navbar navbar-expand-lg bg-white border-bottom sticky-top d-print-none px-3" style="min-height: 65px;">
        <div class="container-fluid p-0">
            <button class="btn btn-outline-secondary me-3" type="button" data-bs-toggle="collapse" data-bs-target="#menuSidebar" aria-expanded="true" aria-controls="menuSidebar" aria-label="Mostrar ou ocultar o menu">
                <i class="bi bi-list fs-5" aria-hidden="true"></i>
            </button>
            <a href="{{ route('home') }}" class="navbar-brand fw-bold text-dark m-0">
                DOMUS <small class="text-muted fs-6 fw-normal">| Lar da Criança</small>
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                @include('partials.acessibilidade')
                @include('partials.user-identity')
            </div>
        </div>
    </header>

    <div class="wrapper-layout">
        @include('partials.navigation')

        <main class="content-layout py-4 flex-grow-1">
            <div class="container-fluid px-4 px-xl-5">

                <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
                    <h3 class="fw-bold text-dark mb-0">Cadastrar Colaborador</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                {{-- No nível da página, e não dentro do formulário: a mensagem
                     tanto pode vir do cadastro quanto do painel ao lado. --}}
                @include('partials.modal-status')
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <div class="row g-4">
                    <div class="col-12 col-xl-7 col-xxl-8">
                        <form action="{{ route('cadastro-funcao.store') }}" method="POST" novalidate>
                            @csrf
                            @if ($errors->any())
                                @include('partials.erros-validacao')
                            @endif
                            <div class="card border-0 shadow-sm bg-white">
                                <div class="card-body p-4 p-md-5">

                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Dados de Acesso</h5>

                                    <div class="row g-4 mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-nome">Nome</label>
                                            <input id="campo-nome" type="text" class="form-control filtro-nome val-nome" name="nome" value="{{ old('nome') }}" placeholder="Ex: Maria" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-sobrenome">Sobrenome</label>
                                            <input id="campo-sobrenome" type="text" class="form-control filtro-nome val-nome" name="sobrenome" value="{{ old('sobrenome') }}" placeholder="Ex: Silva Souza" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-cpf">CPF (Será o Login)</label>
                                            <input id="campo-cpf" type="text" class="form-control mascara-cpf val-cpf" name="cpf" value="{{ old('cpf') }}" maxlength="14" placeholder="000.000.000-00" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-telefone">Telefone / Celular</label>
                                            <input id="campo-telefone" type="text" class="form-control mascara-telefone val-telefone" name="telefone" value="{{ old('telefone') }}" maxlength="15" placeholder="(00) 00000-0000" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-funcao">Função</label>
                                            <select id="campo-funcao" class="form-select" name="funcao" required>
                                                <option value="" @selected(old('funcao') === null) disabled>Selecione a função</option>
                                                <option value="ASSISTENTE_SOCIAL" @selected(old('funcao') === 'ASSISTENTE_SOCIAL')>Assistente Social</option>
                                                <option value="PSICOLOGO" @selected(old('funcao') === 'PSICOLOGO')>Psicólogo(a)</option>
                                                <option value="MEDICO" @selected(old('funcao') === 'MEDICO')>Médico(a)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-senha-provisoria">Senha Provisória</label>
                                            <input id="campo-senha-provisoria" type="password" class="form-control val-senha" name="senha_provisoria" placeholder="Crie uma senha inicial" required minlength="8">
                                            <div class="form-text small">O colaborador deverá trocar esta senha no primeiro login.</div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end border-top pt-4">
                                        <button type="reset" class="btn btn-outline-secondary me-2">Limpar</button>
                                        <button type="submit" class="btn btn-primary fw-bold px-4">Cadastrar Acesso</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Equipe cadastrada ao lado do formulário: quem vai cadastrar
                         alguém precisa saber quem já existe, e é por aqui que se
                         reativa uma conta suspensa. --}}
                    <div class="col-12 col-xl-5 col-xxl-4">
                        <div class="card border-0 shadow-sm bg-white h-100 painel-equipe">
                            <div class="card-header bg-white border-bottom pt-3 pb-3 d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold text-dark mb-0" id="titulo-equipe">Equipe Cadastrada</h5>
                                <span class="badge text-bg-secondary">{{ $colaboradores->count() }}</span>
                            </div>
                            {{-- A lista rola por dentro do painel, que acompanha a altura do
                                 formulário ao lado, em vez de esticar a página inteira. Com
                                 tabindex, a área rola também pelo teclado. --}}
                            <div class="card-body p-0 lista-equipe" role="region" aria-labelledby="titulo-equipe" tabindex="0">
                                <div class="list-group list-group-flush">
                                    @foreach ($colaboradores as $colaborador)
                                        @php $ativo = $colaborador->estaAtivo(); @endphp
                                        <div class="list-group-item py-3 {{ $ativo ? '' : 'bg-body-secondary' }}">
                                            {{-- flex-wrap: no painel estreito (ou com a fonte ampliada)
                                                 os botões descem para baixo do nome em vez de serem cortados. --}}
                                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                                <div class="min-w-0">
                                                    <div class="fw-semibold text-truncate {{ $ativo ? 'text-dark' : 'text-muted' }}">
                                                        {{ $colaborador->nome }}
                                                    </div>
                                                    <div class="small text-muted">
                                                        {{ $colaborador->rotuloTipoUsuario() }}
                                                        @unless ($ativo)
                                                            <span class="badge text-bg-light border ms-1">inativo</span>
                                                        @endunless
                                                    </div>
                                                </div>

                                                @if ($colaborador->id === auth()->id())
                                                    {{-- Desativar a própria conta trancaria a coordenação
                                                         para fora no próximo clique. --}}
                                                    <span class="badge text-bg-light border flex-shrink-0">você</span>
                                                @else
                                                    <div class="d-flex gap-1 flex-shrink-0 ms-auto">
                                                        {{-- Abre o modal de redefinição com o nome e o destino
                                                             desta linha (ver o script no fim da página). --}}
                                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                                data-bs-toggle="modal" data-bs-target="#modalRedefinirSenha"
                                                                data-colaborador="{{ $colaborador->id }}"
                                                                data-nome="{{ $colaborador->nome }}"
                                                                data-destino="{{ route('cadastro-funcao.senha', ['colaborador' => $colaborador->id]) }}"
                                                                aria-label="Redefinir a senha de {{ $colaborador->nome }}">
                                                            Senha
                                                        </button>
                                                        {{-- O formulário continua submetendo sozinho: a confirmação
                                                             é interceptada no submit, de modo que a ação siga
                                                             possível caso o JavaScript falhe. --}}
                                                        <form method="POST"
                                                              action="{{ route('cadastro-funcao.status', ['colaborador' => $colaborador->id]) }}"
                                                              data-confirmar="{{ $ativo ? 'desativar' : 'reativar' }}"
                                                              data-nome="{{ $colaborador->nome }}"
                                                              data-cargo="{{ $colaborador->rotuloTipoUsuario() }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn btn-sm {{ $ativo ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                                                {{ $ativo ? 'Desativar' : 'Reativar' }}
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="card-footer bg-white border-top small text-muted">
                                Contas desativadas perdem o acesso imediatamente, mas permanecem
                                vinculadas aos documentos que produziram.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <footer class="py-1 text-center text-muted border-top bg-white mt-auto small d-print-none">
        <div class="container">
            <span><strong>Domus</strong> — Sistema de Gestão de Acolhimento</span>
            <div class="mt-0 text-secondary" style="font-size: 0.75rem;">
                Desenvolvido por estudantes do <strong>IFRS Campus Erechim</strong>: Anael, Jenyfer e Lucas
            </div>
        </div>
    </footer>

    {{-- Confirmação de mudança de acesso.
         Um modal só, reaproveitado por todas as linhas: o texto e o destino
         do envio vêm do formulário que disparou a ação. --}}
    <div class="modal fade" id="modalConfirmarStatus" tabindex="-1" aria-labelledby="confirmarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="confirmarTitulo"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-0 text-secondary" id="confirmarTexto"></p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn" id="confirmarAcao"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Redefinição de senha. Um modal só, como o de status: o nome e o destino
         do envio vêm do botão da linha. O campo "colaborador" não é usado pelo
         servidor; ele volta em old() quando a validação falha, para o modal
         reabrir apontando para a mesma pessoa. --}}
    @php
        $erroRedefinicao = $errors->redefinicao->first('senha_provisoria');
        $colaboradorComErro = $erroRedefinicao ? $colaboradores->firstWhere('id', (int) old('colaborador')) : null;
    @endphp
    <div class="modal fade" id="modalRedefinirSenha" tabindex="-1" aria-labelledby="redefinirTitulo" aria-hidden="true"
         @if ($colaboradorComErro) data-reabrir @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" novalidate
                  action="{{ $colaboradorComErro ? route('cadastro-funcao.senha', ['colaborador' => $colaboradorComErro->id]) : '' }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="colaborador" value="{{ $colaboradorComErro?->id }}">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="redefinirTitulo">Redefinir senha</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="text-secondary small" id="redefinirTexto">
                        @if ($colaboradorComErro)
                            Nova senha provisória para {{ $colaboradorComErro->nome }}.
                        @endif
                    </p>
                    <label class="form-label fw-medium small" for="campo-senha-redefinida">Senha Provisória</label>
                    <input id="campo-senha-redefinida" type="password" name="senha_provisoria" autocomplete="new-password"
                           class="form-control val-senha @if ($erroRedefinicao) is-invalid @endif" required minlength="8">
                    @if ($erroRedefinicao)
                        <div class="invalid-feedback">{{ $erroRedefinicao }}</div>
                    @endif
                    <div class="form-text small">
                        Entregue a senha pessoalmente. No próximo acesso, o sistema pedirá uma senha nova.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Redefinir senha</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Leva para o modal de redefinição o nome e o destino da linha clicada.
        document.addEventListener('DOMContentLoaded', function () {
            const elemento = document.getElementById('modalRedefinirSenha');
            if (!elemento || !window.bootstrap) {
                return;
            }

            const formulario = elemento.querySelector('form');
            elemento.addEventListener('show.bs.modal', function (evento) {
                const botao = evento.relatedTarget;
                if (!botao) {
                    return;
                }
                formulario.action = botao.dataset.destino;
                formulario.elements.colaborador.value = botao.dataset.colaborador;
                document.getElementById('redefinirTexto').textContent = `Nova senha provisória para ${botao.dataset.nome}.`;
                formulario.elements.senha_provisoria.value = '';
            });
            elemento.addEventListener('shown.bs.modal', function () {
                formulario.elements.senha_provisoria.focus();
            });

            if (elemento.hasAttribute('data-reabrir')) {
                bootstrap.Modal.getOrCreateInstance(elemento).show();
            }
        });
    </script>
    <script>
        // Intercepta o envio dos formulários de status e exige confirmação.
        // Sem este script, os formulários submetem direto, sem confirmação.
        document.addEventListener('DOMContentLoaded', function () {
            const elemento = document.getElementById('modalConfirmarStatus');
            const titulo = document.getElementById('confirmarTitulo');
            const texto = document.getElementById('confirmarTexto');
            const acao = document.getElementById('confirmarAcao');

            if (!elemento || !window.bootstrap) {
                return;
            }

            const modal = bootstrap.Modal.getOrCreateInstance(elemento);
            let pendente = null;

            document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
                form.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    pendente = form;

                    const desativando = form.dataset.confirmar === 'desativar';
                    const nome = form.dataset.nome;

                    titulo.textContent = desativando ? 'Desativar acesso?' : 'Reativar acesso?';
                    texto.textContent = desativando
                        ? `${nome} perderá o acesso ao sistema imediatamente. Os documentos que produziu permanecem no acervo, vinculados ao nome.`
                        : `${nome} voltará a acessar o sistema com as permissões de ${form.dataset.cargo}.`;

                    acao.textContent = desativando ? 'Desativar acesso' : 'Reativar acesso';
                    acao.className = desativando ? 'btn btn-danger' : 'btn btn-primary';

                    modal.show();
                });
            });

            acao.addEventListener('click', function () {
                // submit() não dispara o evento interceptado acima, então o
                // envio segue direto para o servidor.
                pendente?.submit();
            });
        });
    </script>
</body>

</html>
