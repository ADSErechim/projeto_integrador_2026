<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Backup - Domus</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('partials.acessibilidade-inicial')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>

@php
    // Datas gravadas em UTC, exibidas no horário de Brasília (config/backup.php).
    $data = static fn ($valor): string => $valor ? $valor->copy()->timezone($fuso)->format('d/m/Y \à\s H:i') : '—';
    $tamanho = static function (?int $bytes): string {
        if ($bytes === null) return '—';
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 1, ',', '.').' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.').' MB';
        return number_format(max($bytes, 1) / 1024, 0, ',', '.').' KB';
    };
    $situacao = [
        App\Models\Backup::STATUS_CONCLUIDO => ['Concluído', 'text-bg-success'],
        App\Models\Backup::STATUS_FALHOU => ['Falhou', 'text-bg-danger'],
        App\Models\Backup::STATUS_EM_ANDAMENTO => ['Em andamento', 'text-bg-secondary'],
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
                        <h3 class="fw-bold text-dark mb-1">Backup</h3>
                        <div class="text-muted">Cópias de segurança do banco de dados e dos documentos do sistema.</div>
                    </div>
                    <form method="POST" action="{{ route('backup.gerar') }}" data-backup-gerar>
                        @csrf
                        <button type="submit" class="btn btn-primary fw-bold shadow-sm">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>Gerar backup agora
                        </button>
                    </form>
                </div>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    @include('partials.erros-validacao')
                @endif
                @foreach ($alertas as [$nivel, $mensagem])
                    <div class="alert alert-{{ $nivel }} d-flex gap-2" role="alert">
                        <i class="bi {{ $nivel === 'danger' ? 'bi-x-octagon' : 'bi-exclamation-triangle' }} flex-shrink-0" aria-hidden="true"></i>
                        <div>{{ $mensagem }}</div>
                    </div>
                @endforeach

                {{-- Situação --------------------------------------------------- --}}
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="text-muted small fw-medium mb-1">Último backup</div>
                                <div class="fs-5 fw-bold text-dark">{{ $data($ultimoConcluido?->concluidoEm) }}</div>
                                @if ($ultimoConcluido)
                                    <div class="text-muted small mt-1">
                                        {{ $tamanho($ultimoConcluido->bytes) }}
                                        · {{ $ultimoConcluido->verificadoEm ? 'verificado' : 'ainda não verificado' }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="text-muted small fw-medium mb-1">Última cópia em HD externo</div>
                                <div class="fs-5 fw-bold text-dark">{{ $data($ultimaCopia?->copiadoEm) }}</div>
                                @if ($ultimaCopia)
                                    <div class="text-muted small mt-1">{{ $ultimaCopia->midiaCopia }} · por {{ $ultimaCopia->copiadoPor?->nome ?? '—' }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="text-muted small fw-medium mb-1">Backup automático</div>
                                <div class="fs-5 fw-bold text-dark">Todos os dias às {{ config('backup.horario') }}</div>
                                <div class="text-muted small mt-1">
                                    Guarda os {{ config('backup.retencao') }} mais recentes no servidor
                                    @if ($espacoLivre !== null)
                                        · {{ $tamanho((int) $espacoLivre) }} livres
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Passo a passo ------------------------------------------- --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom pt-3 pb-3">
                        <h4 class="fs-5 fw-bold text-dark mb-0">Cópia semanal para o HD externo</h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-lg-7">
                                <ol class="mb-0 ps-3 lh-lg">
                                    <li>Conecte ao seu computador o HD externo <strong>da vez</strong> (os dois HDs se revezam a cada semana).</li>
                                    <li>Na tabela abaixo, clique em <strong>Baixar</strong> no backup mais recente e salve o arquivo <strong>dentro do HD</strong>.</li>
                                    <li>Clique em <strong>Registrar cópia</strong> e informe qual HD recebeu o arquivo (por exemplo, "HD 1").</li>
                                    <li>Remova o HD com segurança, desconecte e guarde-o no local combinado, de preferência fora do prédio.</li>
                                    <li>Não apague o arquivo do seu computador antes de ter certeza de que ele está no HD; depois, apague a cópia do computador.</li>
                                </ol>
                            </div>
                            <div class="col-lg-5">
                                <div class="border rounded p-3 small h-100">
                                    <div class="fw-bold mb-2"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Importante</div>
                                    <ul class="mb-0 ps-3">
                                        <li class="mb-1">O arquivo é protegido por senha. Sem a senha, que fica guardada pela coordenação, ele não pode ser aberto nem restaurado.</li>
                                        <li class="mb-1">Nunca deixe o HD conectado: um vírus ou uma falha de energia pode atingir o servidor e o HD ao mesmo tempo.</li>
                                        <li>Restaurar um backup é tarefa da TI, seguindo o manual do sistema.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Histórico ------------------------------------------------- --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom pt-3 pb-3">
                        <h4 class="fs-5 fw-bold text-dark mb-0">Histórico</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">Data</th>
                                        <th scope="col">Origem</th>
                                        <th scope="col">Tamanho</th>
                                        <th scope="col">Situação</th>
                                        <th scope="col">Cópia em HD</th>
                                        <th scope="col" class="text-end pe-4">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($historico as $backup)
                                        @php [$rotuloSituacao, $classeSituacao] = $situacao[$backup->status] ?? [$backup->status, 'text-bg-secondary']; @endphp
                                        <tr>
                                            <td class="ps-4">{{ $data($backup->iniciadoEm) }}</td>
                                            <td>{{ $backup->origem === App\Models\Backup::ORIGEM_AGENDADO ? 'Automático' : 'Manual'.($backup->usuario ? ' · '.$backup->usuario->nome : '') }}</td>
                                            <td>{{ $tamanho($backup->bytes) }}</td>
                                            <td>
                                                <span class="badge {{ $classeSituacao }}">{{ $rotuloSituacao }}</span>
                                                @if ($backup->verificadoEm)
                                                    <span class="badge text-bg-light border" title="Verificado em {{ $data($backup->verificadoEm) }}">verificado</span>
                                                @endif
                                                @if ($backup->erro)
                                                    <div class="small text-danger mt-1">{{ \Illuminate\Support\Str::limit($backup->erro, 140) }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($backup->copiadoEm)
                                                    {{ $backup->midiaCopia }}
                                                    <div class="small text-muted">{{ $data($backup->copiadoEm) }}</div>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-4">
                                                @if ($backup->arquivoExiste())
                                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                        <a class="btn btn-outline-success btn-sm" href="{{ route('backup.baixar', $backup) }}">
                                                            <i class="bi bi-download me-1" aria-hidden="true"></i>Baixar
                                                        </a>
                                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                                                data-bs-toggle="modal" data-bs-target="#modalCopia"
                                                                data-copia-acao="{{ route('backup.copia', $backup) }}"
                                                                data-copia-arquivo="{{ $data($backup->iniciadoEm) }}">
                                                            Registrar cópia
                                                        </button>
                                                        <form method="POST" action="{{ route('backup.verificar', $backup) }}" data-backup-verificar>
                                                            @csrf
                                                            <button type="submit" class="btn btn-outline-secondary btn-sm">Verificar</button>
                                                        </form>
                                                    </div>
                                                @elseif ($backup->concluido())
                                                    <span class="small text-muted">Removido do servidor</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">Nenhum backup gerado ainda.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 text-muted small px-4 pb-3">
                        Backups antigos são removidos do servidor automaticamente; os que já estão em HD externo continuam lá.
                    </div>
                </div>
            </div>

            {{-- Registro de cópia. Fora do cabeçalho, como todo modal: dentro
                 de um elemento fixo ele ficaria abaixo do fundo escurecido. --}}
            <div class="modal fade" id="modalCopia" tabindex="-1" aria-labelledby="modalCopiaTitulo" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" class="modal-content" data-copia-form>
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title fs-5 fw-bold" id="modalCopiaTitulo">Registrar cópia em HD externo</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small mb-3">Backup de <strong data-copia-rotulo></strong>. Registre só depois de conferir que o arquivo está salvo no HD.</p>
                            <label class="form-label" for="copia-midia">Identificação do HD</label>
                            <input type="text" class="form-control" id="copia-midia" name="midia" maxlength="60" list="midias-usadas" placeholder="Ex.: HD 1" required>
                            <datalist id="midias-usadas">
                                @foreach ($historico->pluck('midiaCopia')->filter()->unique() as $midia)
                                    <option value="{{ $midia }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Registrar</button>
                        </div>
                    </form>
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
        // Preenche o modal de cópia com o backup da linha clicada.
        document.getElementById('modalCopia').addEventListener('show.bs.modal', function (evento) {
            const botao = evento.relatedTarget;
            this.querySelector('[data-copia-form]').action = botao.dataset.copiaAcao;
            this.querySelector('[data-copia-rotulo]').textContent = botao.dataset.copiaArquivo;
        });

        // Geração e verificação levam alguns segundos ou minutos: o botão
        // avisa e fica desabilitado, para não disparar duas vezes.
        document.querySelectorAll('[data-backup-gerar], [data-backup-verificar]').forEach(function (formulario) {
            formulario.addEventListener('submit', function () {
                const botao = formulario.querySelector('button[type="submit"]');
                botao.disabled = true;
                botao.textContent = formulario.hasAttribute('data-backup-gerar') ? 'Gerando backup, aguarde...' : 'Verificando...';
            });
        });
    </script>
</body>

</html>
