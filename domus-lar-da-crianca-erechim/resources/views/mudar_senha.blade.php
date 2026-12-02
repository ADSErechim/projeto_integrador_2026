{{-- Troca da própria senha (SenhaController).

     Recebe:
       $obrigatoria bool — senha provisória definida pela coordenação. Nesse
                    caso a tela é a única acessível (middleware senha.definida),
                    não pede a senha atual e oferece "Sair" em vez de "Voltar".
--}}
<!doctype html>
<html lang="pt-br" data-bs-theme="light">

<head>
    <title>Alterar Senha - Domus</title>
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

        <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 w-100 bg-white" style="max-width: 450px;">

            <div class="text-center mb-4 pb-2">
                <h1 class="h4 fw-bold text-dark mb-2">{{ $obrigatoria ? 'Crie sua senha' : 'Alterar senha' }}</h1>
                <p class="text-secondary small mb-0">
                    @if ($obrigatoria)
                        Você entrou com uma senha provisória, definida pela coordenação.
                        Para continuar, crie uma senha pessoal, que só você conheça.
                    @else
                        {{ auth()->user()->nome }}, informe a senha atual e a nova senha.
                    @endif
                </p>
            </div>

            <form action="{{ route('mudar-senha.store') }}" method="POST" novalidate>
                @csrf
                @method('PUT')

                @unless ($obrigatoria)
                    <div class="mb-3">
                        <label class="form-label fw-medium small" for="senhaAtual">Senha Atual</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary border-end-0">
                                <i class="bi bi-lock" aria-hidden="true"></i>
                            </span>
                            <input type="password" class="form-control border-start-0 ps-0 @error('senha_atual') is-invalid @enderror"
                                name="senha_atual" id="senhaAtual" autocomplete="current-password" required autofocus>
                            @error('senha_atual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endunless

                <div class="mb-3">
                    <label class="form-label fw-medium small" for="novaSenha">Nova Senha</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary border-end-0">
                            <i class="bi bi-key" aria-hidden="true"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0 val-senha @error('nova_senha') is-invalid @enderror"
                            name="nova_senha" id="novaSenha" placeholder="Mínimo de 8 caracteres"
                            autocomplete="new-password" required minlength="8" @if ($obrigatoria) autofocus @endif>
                        @error('nova_senha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-medium small" for="confirmaSenha">Confirmar Nova Senha</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary border-end-0">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0" name="nova_senha_confirmation"
                            id="confirmaSenha" placeholder="Repita a nova senha" autocomplete="new-password"
                            required minlength="8" data-confirma="#novaSenha">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                    {{ $obrigatoria ? 'Salvar e Entrar' : 'Salvar Nova Senha' }}
                </button>
            </form>

            <div class="text-center mt-3">
                @if ($obrigatoria)
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm text-decoration-none">Sair sem alterar</button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="btn btn-link btn-sm text-decoration-none">Voltar ao início</a>
                @endif
            </div>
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
