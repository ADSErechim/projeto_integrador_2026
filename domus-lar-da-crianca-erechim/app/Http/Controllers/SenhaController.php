<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Troca da própria senha.
 *
 * Dois casos, na mesma tela:
 * - obrigatória: a senha atual é provisória (cadastro ou redefinição pela
 *   coordenação). O middleware senha.definida prende o usuário aqui até a
 *   troca. Não pede a senha atual, que acabou de ser usada no login.
 * - voluntária: pelo menu do usuário, e exige a senha atual, para que uma
 *   sessão esquecida aberta não baste para tomar a conta.
 *
 * Cada troca gera o evento "senha_alterada" na auditoria, sem o valor da
 * senha.
 */
class SenhaController extends Controller
{
    public function __construct(private readonly AuditRecorder $auditoria)
    {
    }

    /** Formulário de troca; o texto e o campo de senha atual dependem do caso. */
    public function edit(Request $request): View
    {
        return view('mudar_senha', ['obrigatoria' => $request->user()->precisaTrocarSenha()]);
    }

    /**
     * Grava a nova senha e desliga a marca de senha provisória.
     *
     * A nova senha precisa ser diferente da atual: na troca obrigatória,
     * repetir a provisória manteria uma senha que outra pessoa conhece.
     */
    public function update(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $obrigatoria = $usuario->precisaTrocarSenha();

        $dados = $request->validate([
            'senha_atual' => $obrigatoria ? ['nullable'] : ['required', 'string'],
            'nova_senha' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        if (! $obrigatoria && ! Hash::check($dados['senha_atual'], $usuario->senha)) {
            throw ValidationException::withMessages(['senha_atual' => 'A senha atual não confere.']);
        }

        if (Hash::check($dados['nova_senha'], $usuario->senha)) {
            throw ValidationException::withMessages(['nova_senha' => 'A nova senha precisa ser diferente da atual.']);
        }

        $usuario->update([
            'senha' => $dados['nova_senha'],
            'senhaProvisoria' => false,
            'dataAtualizado' => Carbon::today(),
        ]);

        // O filtro de privacidade descarta toda chave com "senha", inclusive
        // senhaProvisoria; o evento próprio deixa a troca legível na trilha.
        $this->auditoria->recordExternalChange(
            subjectType: User::class,
            subjectId: $usuario->id,
            event: 'senha_alterada',
            newValues: ['troca' => $obrigatoria ? 'obrigatoria' : 'voluntaria'],
            userId: $usuario->id,
            category: 'usuario',
        );

        // Nova sessão a partir da nova senha.
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Senha alterada com sucesso.');
    }
}
