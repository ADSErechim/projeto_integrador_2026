<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Relatórios - Domus</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('partials.acessibilidade-inicial')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>

@php
    $periodo = $relatorio['periodo'];
    $funcionarios = $relatorio['funcionarios'];
    $somenteAtivos = $funcionarios['somenteAtivos'];
    $permanencia = $relatorio['permanencia'];
    $duracao = App\Services\RelatorioGerencial::duracao(...);
    $percentual = App\Services\ExportacaoRelatorio::percentual(...);
    $naoInformado = App\Services\RelatorioGerencial::NAO_INFORMADO;

    // Os filtros em uso seguem para a exportação, que sai com os mesmos números da tela.
    $filtros = array_filter(request()->only(['data_inicio', 'data_fim', 'funcionarios']), 'filled');

    // Nota de rodapé de cada tabela de distribuição, na ordem de ExportacaoRelatorio::distribuicoes().
    $notas = [
        'Faixas do Censo SUAS. Idade no fim do período, ou na data de saída para quem saiu antes dele.',
        '"Não informado" reúne cadastros anteriores ao campo de sexo na ficha.',
        'Órgão que encaminhou o acolhimento, conforme a ficha.',
        'Como registrada na ficha. O campo aceita texto livre, então grafias diferentes da mesma situação aparecem em linhas separadas.',
        'Saídas dentro do período. Egressos anteriores à lista de motivos aparecem com o texto como foi gravado.',
    ];
@endphp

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
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <h3 class="fw-bold text-dark mb-1">Relatórios</h3>
                        {{-- Sem esta linha, "12 acolhidos" não diria se é hoje, no ano ou desde sempre. --}}
                        <div class="text-muted">{{ $descricaoPeriodo }}</div>
                    </div>
                    <div class="d-flex gap-2 d-print-none">
                        <a href="{{ route('relatorios.exportar', ['formato' => 'pdf'] + $filtros) }}" class="btn btn-outline-danger btn-sm btn-sobre-fundo">
                            <i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF
                        </a>
                        <a href="{{ route('relatorios.exportar', ['formato' => 'csv'] + $filtros) }}" class="btn btn-outline-success btn-sm btn-sobre-fundo">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar planilha
                        </a>
                    </div>
                </div>

                {{-- Filtros --------------------------------------------------- --}}
                <form action="{{ route('relatorios') }}" method="GET" class="d-print-none" novalidate>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4">
                            @if ($errors->any())
                                @include('partials.erros-validacao')
                            @endif
                            <div class="row g-3 align-items-end">
                                <div class="col-sm-6 col-md-3 col-xl-2">
                                    <label class="form-label fw-medium small" for="filtro-data-inicio">De</label>
                                    <input type="date" class="form-control" id="filtro-data-inicio" name="data_inicio" value="{{ request('data_inicio') }}" aria-describedby="relatorio-periodo-ajuda">
                                </div>
                                <div class="col-sm-6 col-md-3 col-xl-2">
                                    <label class="form-label fw-medium small" for="filtro-data-fim">Até</label>
                                    <input type="date" class="form-control" id="filtro-data-fim" name="data_fim" value="{{ request('data_fim') }}" aria-describedby="relatorio-periodo-ajuda">
                                </div>
                                <div class="col-md-3 col-xl-3">
                                    <label class="form-label fw-medium small" for="filtro-funcionarios">Funcionários</label>
                                    <select class="form-select" id="filtro-funcionarios" name="funcionarios">
                                        <option value="ativos" @selected($somenteAtivos)>Somente ativos</option>
                                        <option value="todos" @selected(! $somenteAtivos)>Ativos e inativos</option>
                                    </select>
                                </div>
                                <div class="col-md-3 col-xl-5 d-flex justify-content-end gap-2">
                                    <a href="{{ route('relatorios') }}" class="btn btn-outline-secondary">Limpar</a>
                                    <button type="submit" class="btn btn-primary fw-bold shadow-sm">Filtrar</button>
                                </div>
                            </div>
                            <div class="form-text mt-2" id="relatorio-periodo-ajuda">
                                Sem datas, o relatório mostra a situação de hoje. Com datas, conta quem esteve acolhido em algum momento do período.
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Indicadores --------------------------------------------- --}}
                <div class="row g-4 mb-4">
                    @foreach ([
                        ['rotulo' => $periodo['retrato'] ? 'Acolhidos hoje' : 'Acolhidos no período', 'valor' => $relatorio['acolhidos'], 'chave' => 'acolhidos', 'nota' => null],
                        ['rotulo' => $periodo['retrato'] ? 'Egressos (todos os registrados)' : 'Egressos no período', 'valor' => $relatorio['egressos'], 'chave' => 'egressos', 'nota' => null],
                        ['rotulo' => $somenteAtivos ? 'Funcionários ativos' : 'Funcionários (ativos e inativos)', 'valor' => $funcionarios['total'], 'chave' => 'funcionarios', 'nota' => null],
                        ['rotulo' => 'Permanência média dos egressos', 'valor' => $duracao($permanencia['egressos']['media']), 'chave' => 'permanencia-egressos',
                            'nota' => 'Da entrada à saída, entre '.$permanencia['egressos']['quantidade'].' '.($permanencia['egressos']['quantidade'] === 1 ? 'egresso' : 'egressos').($periodo['retrato'] ? '' : ' do período').'.'],
                        ['rotulo' => 'Tempo médio de quem segue acolhido', 'valor' => $duracao($permanencia['atuais']['media']), 'chave' => 'permanencia-atuais',
                            'nota' => 'Da entrada até '.$periodo['fim']->format('d/m/Y').', entre '.$permanencia['atuais']['quantidade'].' '.($permanencia['atuais']['quantidade'] === 1 ? 'acolhido' : 'acolhidos').'.'],
                    ] as $indice => $indicador)
                        <div class="{{ $indice < 3 ? 'col-md-4' : 'col-md-6' }}">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body p-4">
                                    <div class="text-muted small fw-medium mb-1">{{ $indicador['rotulo'] }}</div>
                                    <div class="{{ $indice < 3 ? 'display-6' : 'fs-3' }} fw-bold text-dark" data-indicador="{{ $indicador['chave'] }}">{{ $indicador['valor'] }}</div>
                                    @if ($indicador['nota'])
                                        <div class="text-muted small mt-1">{{ $indicador['nota'] }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($relatorio['semDataEntrada'] > 0)
                    <div class="alert alert-warning small" role="status">
                        {{ $relatorio['semDataEntrada'] }} {{ $relatorio['semDataEntrada'] === 1 ? 'acolhido não tem' : 'acolhidos não têm' }}
                        data de entrada registrada e {{ $relatorio['semDataEntrada'] === 1 ? 'ficou' : 'ficaram' }} fora das contagens de acolhidos.
                    </div>
                @endif

                {{-- Distribuições ------------------------------------------- --}}
                <div class="row g-4 mb-4">
                    @foreach ($distribuicoes as $indice => [$titulo, $coluna, $linhas, $total])
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom pt-3 pb-3">
                                    <h5 class="fw-bold text-dark mb-0">{{ $titulo }}</h5>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col" class="ps-4">{{ $coluna }}</th>
                                                <th scope="col" class="text-end">Quantidade</th>
                                                <th scope="col" class="text-end pe-4">%</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $exibidas = 0; @endphp
                                            @foreach ($linhas as $rotulo => $quantidade)
                                                {{-- "Não informado" zerado é ruído: só aparece quando há
                                                     o que corrigir no cadastro. --}}
                                                @continue($rotulo === $naoInformado && $quantidade === 0)
                                                @php $exibidas++; @endphp
                                                <tr @class(['text-muted' => $quantidade === 0])>
                                                    <td class="ps-4">{{ $rotulo }}</td>
                                                    <td class="text-end">{{ $quantidade }}</td>
                                                    <td class="text-end pe-4">{{ $percentual($quantidade, $total) }}</td>
                                                </tr>
                                            @endforeach
                                            @if ($exibidas === 0)
                                                <tr><td colspan="3" class="text-center text-muted py-4">Nenhum registro no período.</td></tr>
                                            @endif
                                        </tbody>
                                        @if ($exibidas > 0)
                                            <tfoot>
                                                <tr class="fw-bold">
                                                    <td class="ps-4">Total</td>
                                                    <td class="text-end">{{ $total }}</td>
                                                    <td class="text-end pe-4">{{ $total > 0 ? '100%' : '—' }}</td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>
                                <div class="card-footer bg-white border-0 text-muted small px-4 pb-3">{{ $notas[$indice] }}</div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Equipe ------------------------------------------------ --}}
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-bottom pt-3 pb-3">
                                <h5 class="fw-bold text-dark mb-0">Funcionários por função</h5>
                            </div>
                            <div class="card-body p-0">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col" class="ps-4">Função</th>
                                            <th scope="col" class="text-end{{ $somenteAtivos ? ' pe-4' : '' }}">Ativos</th>
                                            @unless ($somenteAtivos)
                                                <th scope="col" class="text-end">Inativos</th>
                                                <th scope="col" class="text-end pe-4">Total</th>
                                            @endunless
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($funcionarios['porFuncao'] as $funcao => $contagem)
                                            <tr>
                                                <td class="ps-4">{{ $funcao }}</td>
                                                <td class="text-end{{ $somenteAtivos ? ' pe-4' : '' }}">{{ $contagem['ativos'] }}</td>
                                                @unless ($somenteAtivos)
                                                    <td class="text-end">{{ $contagem['inativos'] }}</td>
                                                    <td class="text-end pe-4">{{ $contagem['ativos'] + $contagem['inativos'] }}</td>
                                                @endunless
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-bold">
                                            <td class="ps-4">Total</td>
                                            <td class="text-end{{ $somenteAtivos ? ' pe-4' : '' }}">{{ array_sum(array_column($funcionarios['porFuncao'], 'ativos')) }}</td>
                                            @unless ($somenteAtivos)
                                                <td class="text-end">{{ array_sum(array_column($funcionarios['porFuncao'], 'inativos')) }}</td>
                                                <td class="text-end pe-4">{{ $funcionarios['total'] }}</td>
                                            @endunless
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div class="card-footer bg-white border-0 text-muted small px-4 pb-3">
                                A equipe não depende do período: mostra a situação atual de cada conta.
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
