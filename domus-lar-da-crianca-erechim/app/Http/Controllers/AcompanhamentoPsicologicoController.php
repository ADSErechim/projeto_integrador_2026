<?php

namespace App\Http\Controllers;

use App\Models\AcompanhamentoPsicologico;
use App\Models\Acolhido;
use App\Support\Cpf;
use App\Support\TextoRico;
use App\Rules\TextoRicoTamanho;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Registro das sessões semanais de acompanhamento psicológico.
 *
 * Segue o fluxo da visita domiciliar: o acolhido é localizado pelo CPF, sem
 * lista suspensa — uma lista entregaria o rol de crianças acolhidas a quem
 * abrisse a tela, nomes protegidos pelo art. 143 do ECA.
 */
class AcompanhamentoPsicologicoController extends Controller
{
    /** Formulário de registro de uma sessão. */
    public function create(): View
    {
        Gate::authorize('create', AcompanhamentoPsicologico::class);

        return view('acompanhamento_psicologico');
    }

    /**
     * Grava a sessão em nome do psicólogo logado, que passa a ser o único a poder
     * editá-la. Os textos ricos são sanitizados antes de gravar.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AcompanhamentoPsicologico::class);

        $dados = $request->validate([
            'acolhido_cpf' => ['required', 'string'],
            'data_sessao' => ['required', 'date', 'before_or_equal:today'],
            'horario_sessao' => ['required', 'date_format:H:i'],
            'modalidade' => ['required', 'string', Rule::in(AcompanhamentoPsicologico::MODALIDADES)],
            'tema' => ['bail', 'nullable', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
            // Mesmo mínimo do relato da visita: evita o registro vazio de
            // conteúdo ("sessão realizada") que não serve como documento.
            'relato' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(minimo: 20)],
            'encaminhamentos' => ['bail', 'nullable', 'string', 'max:50000'],
        ]);

        foreach (['tema', 'relato', 'encaminhamentos'] as $campoTexto) {
            if (isset($dados[$campoTexto])) {
                $dados[$campoTexto] = TextoRico::sanitizar($dados[$campoTexto]);
            }
        }

        $cpf = Cpf::normalizar($dados['acolhido_cpf']);
        $acolhido = Acolhido::query()->get()->first(
            static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === $cpf
        );
        if ($acolhido === null) {
            return back()->withErrors(['acolhido_cpf' => 'Acolhido não encontrado para o CPF informado.'])->withInput();
        }

        AcompanhamentoPsicologico::query()->create([
            'acolhido_id' => $acolhido->id,
            'psicologo_id' => $request->user()->id,
            'dataSessao' => $dados['data_sessao'],
            'horario' => $dados['horario_sessao'],
            'modalidade' => $dados['modalidade'],
            'tema' => $dados['tema'] ?? null,
            'relato' => $dados['relato'],
            'encaminhamentos' => $dados['encaminhamentos'] ?? null,
        ]);

        return redirect()->route('acompanhamento-psicologico')
            ->with('status', 'Acompanhamento psicológico registrado com sucesso.');
    }
}
