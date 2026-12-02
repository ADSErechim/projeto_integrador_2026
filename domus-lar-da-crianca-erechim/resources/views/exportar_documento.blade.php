<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Exportar Documentos - Domus</title>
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
                    <h3 class="fw-bold text-dark mb-0">Exportar Documentos para PDF</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('exportar-documento.consultar') }}" method="GET" novalidate>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom pt-3 pb-3">
                            <h5 class="fw-bold text-dark mb-0">Pesquisar Acolhido(a)</h5>
                        </div>
                        <div class="card-body p-4">
                            @if ($errors->any())
                                @include('partials.erros-validacao')
                            @endif
                            {{-- Filtros e botão numa linha só em tela ampla: a
                                 altura economizada vai para a lista de seleção
                                 do dossiê, que é o conteúdo principal. --}}
                            <div class="row g-3 align-items-end">
                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-medium small" for="campo-cpf">CPF do Acolhido *</label>
                                    <input id="campo-cpf" type="text" class="form-control mascara-cpf val-cpf" name="cpf" value="{{ request('cpf') }}" maxlength="14" placeholder="000.000.000-00" required>
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    {{-- Sem tipo selecionado a consulta traz todos: o propósito da tela
                                         é montar o dossiê do egresso, que atravessa tipos. --}}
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

                @php
                    // Todos os resultados pertencem ao mesmo acolhido: a busca
                    // parte do CPF. O dossiê é montado para esse acolhido.
                    $exportaveis = collect($resultados)->where('exportavel', true);
                    $acolhidoId = $exportaveis->first()['acolhido_id'] ?? null;
                @endphp

                <section>
                    <form action="{{ $acolhidoId ? route('documentos.dossie', ['acolhido' => $acolhidoId]) : '' }}" method="POST">
                        @csrf
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white border-bottom pt-3 pb-3 d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold text-dark mb-0">Documentos Vinculados</h5>
                                @if ($exportaveis->isNotEmpty())
                                    <span class="badge text-bg-secondary">{{ $exportaveis->count() }} disponível(is) para exportação</span>
                                @endif
                            </div>
                            <div class="card-body p-4">
                                @if ($consultaRealizada)
                                    <div class="table-responsive mb-4">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 3rem;">
                                                        <input type="checkbox" class="form-check-input" id="marcar-todos" aria-label="Marcar todos os documentos">
                                                    </th>
                                                    <th>Tipo</th>
                                                    <th>Identificação</th>
                                                    <th>Detalhes</th>
                                                    <th>Data</th>
                                                    <th class="text-end">Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @forelse ($resultados as $resultado)
                                                @php
                                                    $ehDigitalizado = $resultado['origem'] === 'digitalizado';
                                                    // O dossiê identifica o escaneado por um prefixo
                                                    // próprio: o id é da tabela de digitalizados, não
                                                    // do registro do sistema.
                                                    $referencia = ($ehDigitalizado ? 'digitalizado' : $resultado['tipo_slug'])
                                                        . ':' . $resultado['registro_id'];
                                                @endphp
                                                <tr>
                                                    <td>
                                                        @if ($resultado['exportavel'])
                                                            <input type="checkbox" class="form-check-input doc-selecao" name="documentos[]"
                                                                   value="{{ $referencia }}"
                                                                   aria-label="Incluir {{ $resultado['tipo'] }} no dossiê" checked>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $resultado['tipo'] }}
                                                        @if ($ehDigitalizado)
                                                            <span class="badge text-bg-light border ms-1" title="Documento em papel anexado ao acervo">digitalizado</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $resultado['identificacao'] }}</td>
                                                    <td>{{ $resultado['detalhes'] }}</td>
                                                    <td>{{ $resultado['data'] }}</td>
                                                    <td class="text-end">
                                                        @if ($ehDigitalizado)
                                                            <a class="btn btn-outline-success btn-sm" href="{{ route('digitalizacao.download', ['documento' => $resultado['registro_id']]) }}">Abrir arquivo</a>
                                                        @elseif ($resultado['exportavel'])
                                                            <a class="btn btn-outline-success btn-sm" href="{{ route('documentos.pdf', ['tipo' => $resultado['tipo_slug'], 'registro' => $resultado['registro_id']]) }}">Baixar PDF</a>
                                                        @else
                                                            {{-- A busca cobre tipos que ainda não têm template PDF. --}}
                                                            <span class="text-muted small">sem modelo PDF</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="6" class="text-center text-muted py-4">Nenhum registro encontrado para os filtros informados.</td></tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="text-muted small">O dossiê é entregue como um arquivo ZIP: um PDF por documento do sistema, e os escaneados na pasta <code>digitalizados/</code>.</span>
                                    <button type="submit" class="btn btn-success fw-bold shadow-sm" @disabled($exportaveis->isEmpty())>
                                        Exportar dossiê (ZIP)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </section>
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
    <script>
        // Marcar/desmarcar todos os documentos do dossiê de uma vez.
        document.getElementById('marcar-todos')?.addEventListener('change', function () {
            document.querySelectorAll('.doc-selecao').forEach((item) => { item.checked = this.checked; });
        });
    </script>
</body>

</html>
