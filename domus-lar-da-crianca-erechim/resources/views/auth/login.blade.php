<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Entrar - Domus</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('partials.acessibilidade-inicial')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>

<body>
    @include('partials.acessibilidade', ['flutuante' => true])
    <main class="flex-grow-1 d-flex align-items-center justify-content-center px-3 py-5">

        <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 w-100 bg-white" style="max-width: 420px;">

            <div class="text-center mb-4 pb-2">
                <h4 class="fw-bold text-dark mb-1">DOMUS</h4>
                <p class="text-secondary small">Sistema de Gestão de Acolhimento</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="cpf">CPF</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary border-end-0">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control mascara-cpf val-cpf border-start-0 ps-0 @error('cpf') is-invalid @enderror"
                            id="cpf" name="cpf" value="{{ old('cpf') }}" maxlength="14" placeholder="000.000.000-00"
                            inputmode="numeric" autocomplete="username" required autofocus>
                        @error('cpf')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mb-4">
                    {{-- Sem e-mail, não há recuperação automática: quem esqueceu a
                         senha recebe uma provisória da coordenação. --}}
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0" for="password">Senha</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="collapse"
                            data-bs-target="#ajudaSenha" aria-expanded="false" aria-controls="ajudaSenha">Esqueceu a senha?</button>
                    </div>
                    <div class="collapse" id="ajudaSenha">
                        <div class="alert alert-light border small py-2 mb-2">
                            Procure a coordenação. Ela define uma senha provisória, e o sistema
                            pede que você crie uma nova no próximo acesso.
                        </div>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary border-end-0">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0 @error('password') is-invalid @enderror"
                            id="password" name="password" placeholder="••••••••"
                            autocomplete="current-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mb-3">
                    Entrar no Sistema
                </button>

            </form>
        </div>

    </main>

    <footer class="py-3 text-center text-muted mt-auto small">
        <div class="container">
            Desenvolvido por estudantes do <strong>IFRS Campus Erechim</strong>: Anael, Jenyfer e Lucas
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
