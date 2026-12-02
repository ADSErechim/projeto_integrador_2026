<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Documento de Egresso - Domus</title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold text-dark mb-0">Documento de Egresso</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('egresso.store') }}" method="POST" novalidate>
                    @csrf
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        @include('partials.erros-validacao')
                    @endif
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom pt-3 pb-0">
                            <ul class="nav nav-tabs border-bottom-0" id="egressoTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold text-dark" id="bloco1-tab" data-bs-toggle="tab" data-bs-target="#bloco1" type="button" role="tab">1. Identificação</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco2-tab" data-bs-toggle="tab" data-bs-target="#bloco2" type="button" role="tab">2. Documentos Pessoais</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco3-tab" data-bs-toggle="tab" data-bs-target="#bloco3" type="button" role="tab">3. Outros Documentos</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco4-tab" data-bs-toggle="tab" data-bs-target="#bloco4" type="button" role="tab">4. Responsáveis</button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content" id="egressoTabsContent">
                                <div class="tab-pane fade show active" id="bloco1" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Identificação do Acolhido(a)</h5>
                                    <div class="row g-3">
                                        {{-- CPF digitado, nunca lista suspensa: um <select> com todos
                                             os acolhidos exibiria o rol da casa a quem abrisse a tela. --}}
                                        <div class="col-md-4">
                                            <label for="egresso-cpf" class="form-label fw-medium small">CPF do Acolhido</label>
                                            <input
                                                id="egresso-cpf"
                                                type="text"
                                                class="form-control mascara-cpf val-cpf"
                                                name="egresso_cpf"
                                                value="{{ old('egresso_cpf') }}"
                                                maxlength="14"
                                                inputmode="numeric"
                                                autocomplete="off"
                                                data-acolhido-lookup="{{ route('acolhidos.localizar') }}"
                                                aria-describedby="acolhido-lookup-status"
                                                required
                                            >
                                            <div id="acolhido-lookup-status" class="form-text" aria-live="polite"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="acolhido-nome" class="form-label fw-medium small">Nome do Acolhido</label>
                                            <input id="acolhido-nome" type="text" class="form-control bg-body-secondary text-body-secondary" readonly aria-live="polite">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-data-egresso">Data do Egresso</label>
                                            <input id="campo-data-egresso" type="date" class="form-control val-data-passada" name="data_egresso" value="{{ old('data_egresso') }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-medium small" for="campo-numero-oficial-judicial">Número Judicial</label>
                                            <input id="campo-numero-oficial-judicial" type="text" class="form-control" name="numero_oficial_judicial" value="{{ old('numero_oficial_judicial') }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-medium small" for="motivo-saida">Motivo da Saída</label>
                                            {{-- Lista fechada: o motivo de saída é o dado que
                                                 a instituição precisa contar. Ver Egresso::MOTIVOS_SAIDA. --}}
                                            <select class="form-select" id="motivo-saida" name="motivo_saida" required>
                                                <option value="" @selected(old('motivo_saida') === null) disabled>Selecione</option>
                                                @foreach (App\Models\Egresso::MOTIVOS_SAIDA as $motivo)
                                                    <option value="{{ $motivo }}" @selected(old('motivo_saida') === $motivo)>{{ $motivo }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco2-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco2" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Documentos Pessoais Entregues</h5>
                                    <div class="row g-3">
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_certidao" @checked(old('doc_certidao')) value="1" id="doc1"><label class="form-check-label small" for="doc1">Certidão de Nascimento</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_celular" @checked(old('doc_celular')) value="1" id="doc2"><label class="form-check-label small" for="doc2">Celular</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_rg_cpf" @checked(old('doc_rg_cpf')) value="1" id="doc3"><label class="form-check-label small" for="doc3">RG / CPF</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_eleitor" @checked(old('doc_eleitor')) value="1" id="doc4"><label class="form-check-label small" for="doc4">Título de Eleitor</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_banco" @checked(old('doc_banco')) value="1" id="doc5"><label class="form-check-label small" for="doc5">Cartão Banco Jovem Aprendiz</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_sus" @checked(old('doc_sus')) value="1" id="doc6"><label class="form-check-label small" for="doc6">Cartão SUS</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_vacina" @checked(old('doc_vacina')) value="1" id="doc7"><label class="form-check-label small" for="doc7">Carteira de Vacinação</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_laudos" @checked(old('doc_laudos')) value="1" id="doc8"><label class="form-check-label small" for="doc8">Laudos / Relatórios Médicos</label></div></div>
                                        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="doc_exames" @checked(old('doc_exames')) value="1" id="doc9"><label class="form-check-label small" for="doc9">Exames Importantes</label></div></div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco1-tab')">Voltar</button>
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco3-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco3" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Outros Documentos e Declarações</h5>
                                    <div class="row g-3">
                                        <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="outros_certificados" @checked(old('outros_certificados')) value="1" id="doc10"><label class="form-check-label small" for="doc10">Certificados de Cursos</label></div></div>
                                        <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="outros_declaracoes" @checked(old('outros_declaracoes')) value="1" id="doc11"><label class="form-check-label small" for="doc11">Declarações de Participação em Projetos</label></div></div>
                                        <div class="col-12 mt-3">
                                            <label class="form-label fw-medium small" for="outros-texto-livre-source">Outros (Especificar)</label>
                                            <x-rich-text-editor id="outros-texto-livre" name="outros_texto_livre" :value="old('outros_texto_livre')" rows="3" placeholder="Descreva outros documentos entregues em parágrafos concisos, se houver" max-text="2000" />
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco2-tab')">Voltar</button>
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco4-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco4" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Responsáveis pelo Preenchimento e Egresso</h5>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-responsavel-preenchimento">Responsável pelo Preenchimento</label>
                                            <input id="campo-responsavel-preenchimento" type="text" class="form-control filtro-nome val-nome" name="responsavel_preenchimento" value="{{ old('responsavel_preenchimento') }}" placeholder="Nome do profissional" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-responsavel-egresso">Responsável pelo Egresso(a)</label>
                                            <input id="campo-responsavel-egresso" type="text" class="form-control filtro-nome val-nome" name="responsavel_egresso" value="{{ old('responsavel_egresso') }}" placeholder="Nome do familiar ou responsável legal" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-responsavel-cpf">CPF (Responsável pelo Egresso)</label>
                                            <input id="campo-responsavel-cpf" type="text" class="form-control mascara-cpf val-cpf" name="responsavel_cpf" value="{{ old('responsavel_cpf') }}" placeholder="000.000.000-00" maxlength="14" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-responsavel-telefone">Contato Telefônico</label>
                                            <input id="campo-responsavel-telefone" type="text" class="form-control mascara-telefone val-telefone" name="responsavel_telefone" value="{{ old('responsavel_telefone') }}" placeholder="(00) 00000-0000" maxlength="15" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-data-documento">Data</label>
                                            <input id="campo-data-documento" type="date" class="form-control val-data-passada" name="data_documento" value="{{ old('data_documento') }}" required>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco3-tab')">Voltar</button>
                                        <button type="submit" class="btn btn-success fw-bold shadow-sm">Salvar</button>
                                    </div>
                                </div>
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
