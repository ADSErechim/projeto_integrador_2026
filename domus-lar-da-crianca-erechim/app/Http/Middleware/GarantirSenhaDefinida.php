<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware "senha.definida": enquanto a senha do usuário for provisória
 * (definida pela coordenação), ele só alcança a tela de troca de senha e o
 * "Sair". A senha provisória passou por outra pessoa e não pode virar a
 * senha de uso.
 */
class GarantirSenhaDefinida
{
    /** Rotas liberadas durante a troca obrigatória. */
    private const ROTAS_LIBERADAS = ['mudar-senha', 'mudar-senha.store', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->precisaTrocarSenha() || $request->routeIs(...self::ROTAS_LIBERADAS)) {
            return $next($request);
        }

        // Chamadas de script (consulta de nome por CPF) recebem erro, e não
        // um redirecionamento que viraria HTML onde se espera JSON.
        if ($request->expectsJson()) {
            abort(403, 'Troque a senha provisória para continuar.');
        }

        return redirect()->route('mudar-senha');
    }
}
