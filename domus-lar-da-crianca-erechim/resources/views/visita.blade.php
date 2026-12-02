<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Visita Domiciliar - Domus</title>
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
            @if ($readOnly ?? false)
                @include('documentos.partials.detalhe-registro')
            @else
            <div class="container-fluid px-4 px-xl-5">
                <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
                    <h3 class="fw-bold text-dark mb-0">Registro de Visita Domiciliar</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('visita.store') }}" method="POST" novalidate>
                    @csrf
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        @include('partials.erros-validacao')
                    @endif
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom pt-3 pb-3">
                            <h5 class="fw-bold text-dark mb-0">Formulário de Acompanhamento</h5>
                        </div>

                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="crianca-cpf" class="form-label fw-medium small">CPF do Acolhido</label>
                                    <input
                                        id="crianca-cpf"
                                        type="text"
                                        class="form-control mascara-cpf val-cpf"
                                        name="crianca_cpf"
                                        value="{{ old('crianca_cpf') }}"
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

                                <div class="col-md-6">
                                    <label class="form-label fw-medium small" for="campo-familiares-entrevistados">Familiares Entrevistados</label>
                                    <input id="campo-familiares-entrevistados" type="text" class="form-control filtro-nome val-nome" name="familiares_entrevistados" value="{{ old('familiares_entrevistados') }}" placeholder="Ex: Maria (Mãe) e Carlos (Tio)" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-medium small" for="campo-endereco-visita">Endereço da Visita</label>
                                    <input id="campo-endereco-visita" type="text" class="form-control filtro-texto" name="endereco_visita" value="{{ old('endereco_visita') }}" placeholder="Rua, Número, Bairro, Cidade" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-medium small" for="objetivo-visita-source">Objetivo da Visita</label>
                                    <x-rich-text-editor id="objetivo-visita" name="objetivo_visita" :value="old('objetivo_visita')" rows="3" placeholder="Descreva os objetivos da visita em parágrafos concisos" max-text="2000" required />
                                    <div class="form-text">Pode incluir avaliação familiar, condições habitacionais ou fortalecimento de vínculos.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-medium small" for="campo-data-visita">Data da Visita</label>
                                    <input id="campo-data-visita" type="date" class="form-control val-data-passada" name="data_visita" value="{{ old('data_visita') }}" required>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-medium small" for="campo-horario-visita">Horário</label>
                                    <input id="campo-horario-visita" type="time" class="form-control" name="horario_visita" value="{{ old('horario_visita') }}" required>
                                </div>

                                <div class="col-md-5"></div>

                                <div class="col-md-12">
                                    <label class="form-label fw-medium small" for="campo-profissionais">Profissionais Participantes</label>
                                    <input id="campo-profissionais" type="text" class="form-control filtro-nome val-nome" name="profissionais" value="{{ old('profissionais') }}" placeholder="Ex: Maria Silva (Assistente Social) e João Santos (Psicólogo)" required>
                                </div>

                                <div class="col-12 mt-4">
                                    <label for="relato-visita-source" class="form-label fw-bold text-dark mb-2">Relato / Observações da Visita Domiciliar</label>
                                    <x-rich-text-editor id="relato-visita" name="relato_visita" :value="old('relato_visita')" rows="6" placeholder="Descreva detalhadamente as impressões, infraestrutura da residência, dinâmica familiar observada e encaminhamentos necessários..." min-text="20" required />
                                    <div class="form-text">Registre de forma objetiva os aspectos observados durante o atendimento domiciliar.</div>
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
