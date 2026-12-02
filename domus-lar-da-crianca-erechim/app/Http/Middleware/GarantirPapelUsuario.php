<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware "role": barra com 403 quem não tem um dos papéis da rota, por
 * exemplo role:ASSISTENTE_SOCIAL,COORDENADOR. É a primeira barreira; o
 * controller confere de novo pela Policy.
 */
class GarantirPapelUsuario
{
    /**
     * Permite a continuação somente para os papéis informados na rota.
     */
    public function handle(Request $request, Closure $next, string ...$papeis): Response
    {
        if (! $request->user()?->possuiAlgumPapel($papeis)) {
            abort(403);
        }

        return $next($request);
    }
}
