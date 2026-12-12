<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Digitalizar Documentos - Domus</title>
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
                    <h3 class="fw-bold text-dark mb-0">Digitalização de Documentos</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    @include('partials.erros-validacao')
                @endif

                <div class="row g-4">
                    <div class="col-xl-7 col-xxl-8">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-bottom pt-3 pb-3">
                                <h5 class="fw-bold text-dark mb-0">Anexar Novo Documento</h5>
                            </div>
                            <div class="card-body p-4">
                                <form action="{{ route('digitalizacao.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                                    @csrf
                                    <div class="row g-3">
                                        {{-- CPF digitado, nunca lista suspensa: um <select> com todos
                                             os acolhidos exibiria o rol da casa a quem abrisse a tela. --}}
                                        <div class="col-md-4 col-xxl-3">
                                            <label for="acolhido-cpf" class="form-label fw-medium small">CPF do Acolhido *</label>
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

                                        <div class="col-md-4 col-xxl-3">
                                            <label for="acolhido-nome" class="form-label fw-medium small">Nome do Acolhido</label>
                                            <input id="acolhido-nome" type="text" class="form-control bg-body-secondary text-body-secondary" readonly aria-live="polite">
                                        </div>

                                        <div class="col-md-4 col-xxl-3">
                                            <label for="tipo-documento" class="form-label fw-medium small">Tipo de Documento *</label>
                                            <select class="form-select" name="tipo" id="tipo-documento" required>
                                                <option value="" selected disabled>Selecione</option>
                                                @foreach ($tipos as $valor => $rotulo)
                                                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-md-4 col-xxl-3">
                                            <label for="data-documento" class="form-label fw-medium small">Data do Documento</label>
                                            <input type="date" class="form-control" name="data_documento" id="data-documento" value="{{ old('data_documento') }}" max="{{ now()->format('Y-m-d') }}">
                                        </div>

                                        {{-- Vínculo opcional com um registro já existente no sistema.
                                             O caso comum na implantação é não haver vínculo: o papel
                                             antigo é anterior ao sistema. Quando há, a autorização de
                                             leitura passa a ser a do registro, e não a do tipo. --}}
                                        <div class="col-md-8 col-xxl-6">
                                            <label for="registro-id" class="form-label fw-medium small">Registro correspondente no sistema</label>
                                            <select class="form-select" name="registro_id" id="registro-id"
                                                    data-url="{{ route('digitalizacao.registros') }}"
                                                    data-vinculaveis="{{ implode(',', $tiposVinculaveis) }}"
                                                    data-selecionado="{{ old('registro_id') }}" disabled>
                                                <option value="">Informe o CPF e o tipo primeiro</option>
                                            </select>
                                            <div class="form-text" id="registro-ajuda">
                                                Opcional. Deixe em branco para documentos anteriores ao sistema.
                                            </div>
                                        </div>

                                        <div class="col-12 col-xxl-6">
                                            <label for="descricao" class="form-label fw-medium small">Descrição / Observação</label>
                                            <input type="text" class="form-control filtro-texto" name="descricao" id="descricao" value="{{ old('descricao') }}" maxlength="255" placeholder="Ex: via assinada pela genitora, arquivo físico pasta 12">
                                        </div>

                                        <div class="col-12 mt-4">
                                            <label for="arquivo" class="form-label fw-bold text-dark mb-2">Arquivo Digitalizado *</label>
                                            <div class="border rounded p-3 bg-light">
                                                <div class="seletor-arquivo position-relative d-flex align-items-center gap-3 border rounded bg-white px-2 py-2">
                                                    <span class="btn btn-outline-secondary btn-sm flex-shrink-0">
                                                        <i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Selecionar arquivo
                                                    </span>
                                                    <span id="arquivo-nome" class="small text-muted text-truncate" aria-live="polite">
                                                        Nenhum arquivo selecionado
                                                    </span>
                                                    <input class="seletor-arquivo-input position-absolute top-0 start-0 w-100 h-100 opacity-0"
                                                           type="file" name="arquivo" id="arquivo"
                                                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                                           capture="environment" aria-label="Selecionar arquivo digitalizado" required>
                                                </div>
                                                <div id="arquivo-ajuda" class="form-text mt-2">
                                                    Formatos: {{ strtoupper(implode(', ', $extensoes)) }}.
                                                    Máximo {{ number_format($maxKilobytes / 1024, 0, ',', '.') }} MB.
                                                    O mesmo arquivo enviado duas vezes ocupa espaço uma vez só.
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 mt-4 d-flex justify-content-end pt-3 border-top">
                                            <button type="submit" class="btn btn-success fw-bold shadow-sm">Salvar</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-5 col-xxl-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-bottom pt-3 pb-3">
                                <h5 class="fw-bold text-dark mb-0">Últimos Envios</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush rounded-bottom">
                                    @forelse ($ultimosEnvios as $envio)
                                        <div class="list-group-item py-3">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div class="min-w-0">
                                                    <div class="fw-semibold text-dark text-truncate">{{ $envio->acolhido?->nome ?? 'Acolhido removido' }}</div>
                                                    <div class="small text-muted">
                                                        {{ $envio->rotuloTipo() }}
                                                        @if ($envio->vinculado())
                                                            <span class="badge text-bg-light border ms-1">vinculado</span>
                                                        @endif
                                                    </div>
                                                    @if ($envio->descricao)
                                                        <div class="small text-secondary text-truncate">{{ $envio->descricao }}</div>
                                                    @endif
                                                    <div class="small text-muted mt-1">
                                                        {{ $envio->enviadoEm?->format('d/m/Y H:i') }}
                                                        · {{ number_format($envio->bytes / 1024, 0, ',', '.') }} KB
                                                        · {{ strtoupper($envio->extensao()) }}
                                                    </div>
                                                </div>
                                                <a class="btn btn-outline-primary btn-sm flex-shrink-0"
                                                   href="{{ route('digitalizacao.download', ['documento' => $envio->id]) }}">Abrir</a>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="list-group-item py-4 text-center text-muted">
                                            Nenhum documento digitalizado ainda.
                                        </div>
                                    @endforelse
                                </div>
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
    <script>
        // Carrega os registros do acolhido que podem receber o vínculo. A lista
        // depende do CPF E do tipo, então é buscada no servidor a cada
        // mudança em vez de embarcar todos os registros de todos na página.
        const arquivo = document.getElementById('arquivo');
        const arquivoNome = document.getElementById('arquivo-nome');
        arquivo?.addEventListener('change', () => {
            arquivoNome.textContent = arquivo.files?.[0]?.name || 'Nenhum arquivo selecionado';
        });

        (function () {
            const acolhido = document.getElementById('acolhido-cpf');
            const tipo = document.getElementById('tipo-documento');
            const registro = document.getElementById('registro-id');
            const ajuda = document.getElementById('registro-ajuda');

            if (!acolhido || !tipo || !registro) {
                return;
            }

            // Só consulta com o CPF completo; a máscara entrega 14 caracteres.
            const cpfCompleto = () => acolhido.value.replace(/\D/g, '').length === 11;

            const vazio = (texto) => {
                registro.innerHTML = '';
                registro.appendChild(new Option(texto, ''));
                registro.disabled = true;
            };

            // Tipos que o sistema emite e que, por isso, possuem registros a
            // que o escaneado pode ser vinculado.
            const vinculaveis = (registro.dataset.vinculaveis || '').split(',').filter(Boolean);

            async function carregar() {
                if (!cpfCompleto() || !tipo.value) {
                    vazio('Informe o CPF e o tipo primeiro');
                    ajuda.textContent = 'Opcional. Deixe em branco para documentos anteriores ao sistema.';
                    return;
                }

                // Tipo sem formulário no sistema: não há registro a vincular,
                // então nem vale consultar o servidor.
                if (!vinculaveis.includes(tipo.value)) {
                    vazio('Não se aplica a este tipo de documento');
                    ajuda.textContent = 'Documentos deste tipo não são gerados pelo sistema e entram apenas por digitalização.';
                    return;
                }

                vazio('Carregando...');
                const url = new URL(registro.dataset.url, window.location.origin);
                url.searchParams.set('cpf', acolhido.value);
                url.searchParams.set('tipo', tipo.value);

                try {
                    const resposta = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!resposta.ok) {
                        vazio('Não foi possível carregar os registros');
                        return;
                    }

                    const registros = await resposta.json();
                    registro.innerHTML = '';
                    registro.appendChild(new Option('Sem vínculo (documento anterior ao sistema)', ''));

                    registros.forEach((item) => {
                        registro.appendChild(new Option(item.rotulo, item.id));
                    });

                    registro.disabled = false;
                    // Repopula a escolha anterior quando a validação devolve o formulário.
                    if (registro.dataset.selecionado) {
                        registro.value = registro.dataset.selecionado;
                        registro.dataset.selecionado = '';
                    }

                    ajuda.textContent = registros.length === 0
                        ? 'Este acolhido ainda não tem registro deste tipo no sistema.'
                        : 'Opcional. Vincular faz o escaneado seguir a mesma regra de acesso do registro.';
                } catch (erro) {
                    vazio('Não foi possível carregar os registros');
                }
            }

            // O CPF é digitado, então a consulta espera a digitação parar;
            // sem isso dispararia uma requisição por tecla.
            let aguardando;
            acolhido.addEventListener('input', () => {
                clearTimeout(aguardando);
                if (!cpfCompleto()) {
                    vazio('Informe o CPF e o tipo primeiro');
                    return;
                }
                aguardando = setTimeout(carregar, 350);
            });
            tipo.addEventListener('change', carregar);

            // Formulário devolvido pela validação já vem com CPF e tipo.
            if (cpfCompleto() && tipo.value) {
                carregar();
            }
        })();
    </script>
</body>

</html>
