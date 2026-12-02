<?php

namespace App\Http\Controllers;

use App\Models\NotificacaoSistema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gerencia as notificações internas exibidas no sininho do sistema.
 */
class NotificacaoController extends Controller
{
    /**
     * Marca a notificação como lida e redireciona diretamente para a tela do documento.
     */
    public function abrir(Request $request, NotificacaoSistema $notificacao): RedirectResponse
    {
        abort_unless((int) $notificacao->usuario_id === (int) $request->user()->id, 403);

        if ($notificacao->lida_em === null) {
            $notificacao->update(['lida_em' => now()]);
        }

        return redirect($notificacao->url_destino);
    }

    /**
     * Marca todas as notificações do usuário logado como lidas.
     */
    public function marcarTodasLidas(Request $request): RedirectResponse
    {
        NotificacaoSistema::query()
            ->where('usuario_id', $request->user()->id)
            ->whereNull('lida_em')
            ->update(['lida_em' => now()]);

        return back();
    }
}
