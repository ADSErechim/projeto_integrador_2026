<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Models\VisitaDomiciliar;
use App\Support\Cpf;
use App\Support\TextoRico;
use App\Rules\TextoRicoTamanho;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Relatório de visita domiciliar da equipe social à família do acolhido. */
class VisitaDomiciliarController extends Controller
{
    /** Formulário de visita. */
    public function create(): View
    {
        Gate::authorize('create', VisitaDomiciliar::class);

        return view('visita');
    }

    // A busca do nome por CPF vive em ConsultaAcolhidoController: os demais
    // formulários precisam dela e não pertencem ao papel de assistente social.

    /**
     * Grava a visita com o usuário logado como autor, o único que poderá
     * editá-la depois.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', VisitaDomiciliar::class);

        $dados = $request->validate([
            'crianca_cpf' => ['required', 'string'],
            'familiares_entrevistados' => ['required', 'string', 'max:255'],
            'endereco_visita' => ['required', 'string', 'max:255'],
            'objetivo_visita' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
            'data_visita' => ['required', 'date'],
            'horario_visita' => ['required', 'date_format:H:i'],
            'profissionais' => ['required', 'string', 'max:255'],
            'relato_visita' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(minimo: 20)],
        ]);

        foreach (['objetivo_visita', 'relato_visita'] as $campoTexto) {
            $dados[$campoTexto] = TextoRico::sanitizar($dados[$campoTexto]);
        }

        $acolhido = Acolhido::query()->get()->first(
            static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === Cpf::normalizar($dados['crianca_cpf'])
        );
        if ($acolhido === null) {
            return back()->withErrors(['crianca_cpf' => 'Acolhido não encontrado para o CPF informado.'])->withInput();
        }

        // O horário persistido combina a data e a hora informadas em campos separados.
        VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => $dados['familiares_entrevistados'],
            'endereco' => $dados['endereco_visita'],
            'objetivoVisita' => $dados['objetivo_visita'],
            'dataVisita' => $dados['data_visita'],
            'profissionais' => $dados['profissionais'],
            'horario' => Carbon::createFromFormat('Y-m-d H:i', $dados['data_visita'].' '.$dados['horario_visita']),
            'anotacoes' => $dados['relato_visita'],
            'assistente_social_id' => $request->user()->id,
        ]);

        return redirect()->route('visita')->with('status', 'Visita domiciliar cadastrada com sucesso.');
    }
}
