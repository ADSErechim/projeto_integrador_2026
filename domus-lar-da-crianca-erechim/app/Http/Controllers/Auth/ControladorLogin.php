<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Cpf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Entrada e saída do sistema. O login é pelo CPF do colaborador, com ou sem
 * pontuação, e só usuários ativos entram.
 */
class ControladorLogin extends Controller
{
    /**
     * Exibe o formulário de entrada do sistema.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Valida o CPF, autentica o usuário e regenera a sessão.
     */
    public function store(Request $request): RedirectResponse
    {
        $dadosValidados = $request->validate([
            'cpf' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'cpf.required' => 'Informe o CPF.',
            'password.required' => 'Informe a senha.',
        ]);

        $cpf = Cpf::normalizar($dadosValidados['cpf']);

        if (! Cpf::ehValido($cpf)) {
            return back()->withErrors(['cpf' => 'Informe um CPF válido.'])->withInput($request->except('password'));
        }

        $usuario = User::query()->where('cpf', $cpf)->first();

        // Conta inexistente, inativa ou senha errada recebem a mesma mensagem:
        // a tela de login não pode servir para descobrir quais CPFs têm conta.
        if ($usuario === null || ! $usuario->estaAtivo()) {
            return back()->withErrors(['cpf' => 'CPF ou senha inválidos.'])->withInput($request->except('password'));
        }

        if (! Auth::attempt(['cpf' => $cpf, 'password' => $dadosValidados['password']])) {
            return back()->withErrors(['cpf' => 'CPF ou senha inválidos.'])->withInput($request->except('password'));
        }

        $request->session()->regenerate();

        // Senha provisória: a troca vem antes de qualquer outra tela. A
        // página inicial é pública e não passa pelo middleware senha.definida.
        if ($usuario->precisaTrocarSenha()) {
            return redirect()->route('mudar-senha');
        }

        return redirect()->intended(route('home'));
    }

    /**
     * Encerra a sessão e invalida o token anterior.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
