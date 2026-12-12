<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Acompanhamento Psicológico - Domus</title>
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
            {{-- A mesma view serve de tela de leitura, aberta pela busca de
                 documentos — ver DocumentoRegistroController. --}}
            @if ($readOnly ?? false)
                @include('documentos.partials.detalhe-registro')
            @else
            <div class="container-fluid px-4 px-xl-5">
                <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
                    <h3 class="fw-bold text-dark mb-0">Acompanhamento Psicológico</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('acompanhamento-psicologico.store') }}" method="POST" novalidate>
                    @csrf
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        @include('partials.erros-validacao')
                    @endif
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom pt-3 pb-3">
                            <h5 class="fw-bold text-dark mb-0">Registro de Sessão</h5>
                        </div>

                        <div class="card-body p-4">
                            <div class="alert alert-light border small mb-4" role="note">
                                <i class="bi bi-shield-lock me-1"></i>
                                Registro sob sigilo profissional: consultado apenas por psicólogos e pela coordenação.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="acolhido-cpf" class="form-label fw-medium small">CPF do Acolhido</label>
                                    <input
                                        id="acolhido-cpf"
                                        type="text"
                                        class="form-control mascara-cpf val-cpf"
                                        name="acolhido_cpf"
                                        value="{{ old('acolhido_cpf') }}"
                                        maxlength="14"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        data-acolhido-lookup="{{ route('acolhidos.localizar') }}"
                                        aria-describedby="acolhido-lookup-status"
                                        required
                                    >
                                    <div id="acolhido-lookup-status" class="form-text" aria-live="polite"></div>
                                </div>

                                <div class="col-md-6">
                                    <label for="acolhido-nome" class="form-label fw-medium small">Nome do Acolhido</label>
                                    <input id="acolhido-nome" type="text" class="form-control bg-body-secondary text-body-secondary" readonly aria-live="polite">
                                </div>

                                <div class="col-md-4">
                                    <label for="data-sessao" class="form-label fw-medium small">Data da Sessão</label>
                                    <input type="date" class="form-control val-data-passada" id="data-sessao" name="data_sessao" value="{{ old('data_sessao') }}" required>
                                </div>

                                <div class="col-md-3">
                                    <label for="horario-sessao" class="form-label fw-medium small">Horário</label>
                                    <input type="time" class="form-control" id="horario-sessao" name="horario_sessao" value="{{ old('horario_sessao') }}" required>
                                </div>

                                <div class="col-md-5">
                                    <label for="modalidade" class="form-label fw-medium small">Modalidade</label>
                                    {{-- Ver AcompanhamentoPsicologico::MODALIDADES. --}}
                                    <select class="form-select" id="modalidade" name="modalidade" required>
                                        <option value="" @selected(old('modalidade') === null) disabled>Selecione</option>
                                        @foreach (App\Models\AcompanhamentoPsicologico::MODALIDADES as $modalidade)
                                            <option value="{{ $modalidade }}" @selected(old('modalidade') === $modalidade)>{{ $modalidade }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="tema-source" class="form-label fw-medium small">Tema / Objetivo da Sessão <span class="text-muted fw-normal">(opcional)</span></label>
                                    <x-rich-text-editor id="tema" name="tema" :value="old('tema')" rows="3" placeholder="Descreva o tema e objetivo em parágrafos concisos" max-text="2000" />
                                    <div class="form-text">Ex.: adaptação institucional, vínculos familiares ou manejo de ansiedade.</div>
                                </div>

                                <div class="col-12 mt-4">
                                    <label for="relato-source" class="form-label fw-bold text-dark mb-2">Relato da Sessão</label>
                                    <x-rich-text-editor id="relato" name="relato" :value="old('relato')" rows="7" placeholder="Descreva o andamento da sessão, os conteúdos trabalhados e as observações relevantes ao acompanhamento..." min-text="20" required />
                                    <div class="form-text">Registre apenas o necessário ao acompanhamento do caso.</div>
                                </div>

                                <div class="col-12">
                                    <label for="encaminhamentos-source" class="form-label fw-medium small">Encaminhamentos / Próximos Passos <span class="text-muted fw-normal">(opcional)</span></label>
                                    <x-rich-text-editor id="encaminhamentos" name="encaminhamentos" :value="old('encaminhamentos')" rows="3" placeholder="Ex: encaminhamento à fonoaudiologia, sessão com a família na próxima semana" />
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                <a href="{{ route('home') }}" class="btn btn-outline-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-success fw-bold shadow-sm">Salvar</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            @endif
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
