<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Buscar Documentos - Domus</title>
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
                    <h3 class="fw-bold text-dark mb-0">Buscar Documentos</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('buscar-documento.consultar') }}" method="GET" novalidate>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom pt-3 pb-3">
                            <h5 class="fw-bold text-dark mb-0">Critérios de Busca</h5>
                        </div>
                        <div class="card-body p-4">
                            @if ($errors->any())
                                @include('partials.erros-validacao')
                            @endif
                            {{-- Em tela ampla os filtros e o botão cabem numa
                                 linha só; empilhar consumiria altura que a
                                 lista de resultados aproveita melhor. --}}
                            <div class="row g-3 align-items-end">
                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-medium small" for="campo-cpf">CPF do Acolhido *</label>
                                    <input id="campo-cpf" type="text" class="form-control mascara-cpf val-cpf" name="cpf" value="{{ request('cpf') }}" maxlength="14" placeholder="000.000.000-00" required>
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-medium small" for="campo-tipo">Tipo de Documento</label>
                                    <select id="campo-tipo" class="form-select" name="tipo">
                                        <option value="">Todos os tipos</option>
                                        @foreach ($tiposDocumento as $valor => $rotulo)
                                            <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $rotulo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @include('partials.filtro-periodo')
                                <div class="col-md-4 col-xl-2 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary fw-bold shadow-sm">Pesquisar</button>
                                </div>
                            </div>
                            <div class="form-text mt-2" id="filtro-periodo-ajuda">Período opcional. Preencha só "De" para documentos a partir de uma data, só "Até" para documentos até uma data, ou os dois para um intervalo.</div>
                        </div>
                    </div>
                </form>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom pt-3 pb-3">
                        <h5 class="fw-bold text-dark mb-0">Resultados</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">Tipo</th>
                                        <th scope="col">Identificação</th>
                                        <th scope="col">Detalhes</th>
                                        <th scope="col">Data</th>
                                        <th scope="col" class="text-end pe-4">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @php
                                    // Os filtros viajam junto no link de visualização, agrupados em
                                    // busca[...], para que o "Voltar" da tela de leitura refaça esta
                                    // mesma consulta em vez de abrir a busca em branco.
                                    $parametrosBusca = App\Http\Controllers\ConsultaDocumentosController::parametrosBusca(request()->query());
                                @endphp
                                @forelse ($resultados as $resultado)
                                    <tr>
                                        <td class="ps-4">
                                            {{ $resultado['tipo'] }}
                                            @if ($resultado['origem'] === 'digitalizado')
                                                <span class="badge text-bg-light border ms-1" title="Documento em papel anexado ao acervo">digitalizado</span>
                                            @endif
                                        </td>
                                        <td>{{ $resultado['identificacao'] }}</td>
                                        <td>{{ $resultado['detalhes'] }}</td>
                                        <td>{{ $resultado['data'] }}</td>
                                        <td class="text-end pe-4">
                                            @if ($resultado['origem'] === 'digitalizado')
                                                {{-- Escaneado não tem tela de leitura: o próprio
                                                     arquivo é o conteúdo. --}}
                                                <a class="btn btn-outline-success btn-sm" href="{{ route('digitalizacao.download', ['documento' => $resultado['registro_id']]) }}">Abrir arquivo</a>
                                            @else
                                                {{-- Nem todo tipo alcançado pela busca tem tela de leitura;
                                                     oferecer o botão nesses casos levaria a um 404. --}}
                                                @if ($resultado['visualizavel'])
                                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('documentos.show', ['acolhido' => $resultado['acolhido_id'], 'tipo' => $resultado['tipo_slug'], 'registro' => $resultado['registro_id']] + $parametrosBusca) }}">Visualizar</a>
                                                @endif
                                                {{-- Só os tipos com template têm PDF; os demais aparecem apenas
                                                     para consulta em tela. --}}
                                                @if ($resultado['exportavel'])
                                                    <a class="btn btn-outline-success btn-sm" href="{{ route('documentos.pdf', ['tipo' => $resultado['tipo_slug'], 'registro' => $resultado['registro_id']]) }}">Baixar PDF</a>
                                                @endif
                                                {{-- Registro que o sistema modela mas não emite nem exibe: só
                                                     existe como linha no banco até alguém digitalizar a via. --}}
                                                @unless ($resultado['visualizavel'] || $resultado['exportavel'])
                                                    <span class="text-muted small">registro sem documento</span>
                                                @endunless
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    @if ($consultaRealizada)
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Nenhum documento encontrado para o CPF e o período informados.</td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Informe o CPF do acolhido para consultar seus documentos.</td>
                                        </tr>
                                    @endif
                                @endforelse
                                </tbody>
                            </table>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
