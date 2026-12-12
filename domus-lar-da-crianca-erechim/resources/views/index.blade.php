<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Início - Domus</title>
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
            <button class="btn btn-outline-secondary me-3" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuSidebar" aria-expanded="true" aria-controls="menuSidebar" aria-label="Mostrar ou ocultar o menu">
                <i class="bi bi-list fs-5" aria-hidden="true"></i>
            </button>
            <a href="{{ route('home') }}" class="navbar-brand fw-bold text-dark m-0">
                DOMUS <small class="text-muted fs-6 fw-normal">| Lar da Criança</small>
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                @include('partials.acessibilidade')
                @auth
                    @include('partials.user-identity')
                @else
                    <a class="btn btn-danger btn-sm" href="{{ route('login') }}">Entrar</a>
                @endauth
            </div>
        </div>
    </header>

    <div class="wrapper-layout">
        @include('partials.navigation')

        <main class="content-layout py-5 flex-grow-1">
            <div class="container-fluid px-4 px-xl-5">
                {{-- Destino de quem acabou de trocar a senha. --}}
                @include('partials.modal-status')
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                <div class="mb-5 border-bottom pb-4">
                    <h2 class="fw-bold text-dark mb-3">Bem-vindo(a) ao Sistema Domus</h2>
                    <p class="text-secondary fs-6 mb-1">
                        Toda a navegação do sistema é feita através do <strong>menu lateral</strong>.
                        Clique no ícone de linhas (<i class="bi bi-list border rounded px-1"></i>) no canto superior
                        esquerdo para abrir ou recolher o menu.
                    </p>
                    <p class="text-secondary fs-6 mb-0">
                        Abaixo está um guia detalhado sobre como utilizar as ferramentas disponíveis no menu.
                    </p>
                </div>

                <div class="row g-4">
                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 position-relative bg-white">
                            <div class="position-absolute top-0 end-0 pt-4 pe-4 text-secondary opacity-25 fw-bold fs-5 numero-decorativo" data-numero="01" aria-hidden="true"></div>
                            <div class="mb-4">
                                <span class="d-inline-block bg-danger-subtle text-danger p-3 rounded-3">
                                    <i class="bi bi-file-earmark-text fs-5"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-3">Cadastre o Acolhimento</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Acesse <strong>Ficha de Acolhimento</strong> no menu para registrar a entrada. Preencha
                                os dados de encaminhamento, pertences, vínculos familiares e documentação física
                                entregue.
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 position-relative bg-white">
                            <div class="position-absolute top-0 end-0 pt-4 pe-4 text-secondary opacity-25 fw-bold fs-5 numero-decorativo" data-numero="02" aria-hidden="true"></div>
                            <div class="mb-4">
                                <span class="d-inline-block bg-danger-subtle text-danger p-3 rounded-3">
                                    <i class="bi bi-upc-scan fs-5"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-3">Digitalize o Acervo</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Em <strong>Digitalizar Documentos</strong>, envie os documentos em papel que o sistema
                                não emite, como certidões, carteiras de vacinação e receitas médicas.
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 position-relative bg-white">
                            <div class="position-absolute top-0 end-0 pt-4 pe-4 text-secondary opacity-25 fw-bold fs-5 numero-decorativo" data-numero="03" aria-hidden="true"></div>
                            <div class="mb-4">
                                <span class="d-inline-block bg-danger-subtle text-danger p-3 rounded-3">
                                    <i class="bi bi-house fs-5"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-3">Acompanhe Atendimentos</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Acesse a <strong>Visita Domiciliar</strong> no menu lateral sempre que precisar relatar
                                e anexar o acompanhamento de visitas feitas à família de origem ou extensa.
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 position-relative bg-white">
                            <div class="position-absolute top-0 end-0 pt-4 pe-4 text-secondary opacity-25 fw-bold fs-5 numero-decorativo" data-numero="04" aria-hidden="true"></div>
                            <div class="mb-4">
                                <span class="d-inline-block bg-danger-subtle text-danger p-3 rounded-3">
                                    <i class="bi bi-download fs-5"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-3">Exporte Documentos</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Vá em <strong>Exportar Documentos</strong> para gerar versões em PDF ou para impressão
                                de fichas de acolhimento, relatórios de visita e formulários de desligamento (egresso).
                            </p>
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
