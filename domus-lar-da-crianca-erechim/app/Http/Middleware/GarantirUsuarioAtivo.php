<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware "active": barra com 403 o usuário desativado pela coordenação,
 * inclusive quem já estava com a sessão aberta no momento da desativação.
 */
class GarantirUsuarioAtivo
{
    /**
     * Permite a continuação somente para usuários autenticados e ativos.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->estaAtivo()) {
            abort(403, 'Usuário inativo.');
        }

        return $next($request);
    }
}
