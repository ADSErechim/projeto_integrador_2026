<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Models\Egresso;
use App\Models\FichaDocumentosEgresso;
use App\Support\Cpf;
use App\Support\TextoRico;
use App\Rules\TextoRicoTamanho;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Documento de egresso: a saída do acolhido da instituição.
 *
 * Registra o egresso (com o tempo de permanência calculado), a ficha dos
 * documentos entregues e muda a situação do acolhido para EGRESSO, tudo numa
 * transação. Cada acolhido tem um único egresso.
 */
class EgressoController extends Controller
{
    /** Formulário de egresso. */
    public function create(): View
    {
        Gate::authorize('create', Egresso::class);
        Gate::authorize('create', FichaDocumentosEgresso::class);

        // Sem lista de acolhidos: o formulário localiza pelo CPF digitado.
        return view('egresso');
    }

    /**
     * Valida e grava o egresso. O motivo de saída é de lista fechada
     * (Egresso::MOTIVOS_SAIDA) para poder ser contado nos relatórios.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Egresso::class);
        Gate::authorize('create', FichaDocumentosEgresso::class);

        $dados = $request->validate([
            'egresso_cpf' => ['required', 'string'],
            'data_egresso' => ['required', 'date'],
            'motivo_saida' => ['required', 'string', Rule::in(Egresso::MOTIVOS_SAIDA)],
            'numero_oficial_judicial' => ['nullable', 'string', 'max:255'],
            'data_documento' => ['required', 'date'],
            'responsavel_preenchimento' => ['required', 'string', 'max:255'],
            'responsavel_egresso' => ['required', 'string', 'max:255'],
            'responsavel_telefone' => ['required', 'string', 'max:255'],
            'outros_texto_livre' => ['bail', 'nullable', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
        ]);

        if (isset($dados['outros_texto_livre'])) {
            $dados['outros_texto_livre'] = TextoRico::sanitizar($dados['outros_texto_livre']);
        }

        $acolhido = Acolhido::query()->get()->first(
            static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === Cpf::normalizar($dados['egresso_cpf'])
        );
        if ($acolhido === null) {
            return back()->withErrors(['egresso_cpf' => 'Acolhido não encontrado para o CPF informado.'])->withInput();
        }
        if ($acolhido->egresso()->exists()) {
            return back()->withErrors(['egresso_cpf' => 'Este acolhido já possui um registro de egresso.'])->withInput();
        }

        $documentos = collect($request->all())
            ->filter(static fn ($value, string $key): bool => str_starts_with($key, 'doc_') || str_starts_with($key, 'outros_'))
            ->all();

        // O egresso, sua ficha documental e a mudança de status do acolhido são uma única operação.
        DB::transaction(function () use ($dados, $acolhido, $documentos, $request): void {
            $dataEgresso = Carbon::parse($dados['data_egresso']);
            $egresso = Egresso::query()->create([
                'dataEgresso' => $dataEgresso,
                'motivoSaida' => $dados['motivo_saida'],
                'numeroOficialJudicial' => $dados['numero_oficial_judicial'] ?? null,
                'tempoPermanenciaDias' => $acolhido->dataEntrada ? Carbon::parse($acolhido->dataEntrada)->diffInDays($dataEgresso) : null,
                'acolhido_id' => $acolhido->id,
                'assistente_social_id' => $request->user()->id,
            ]);

            FichaDocumentosEgresso::query()->create([
                'dataArquivamento' => $dados['data_documento'],
                // A aplicação registra a data limite como vinte anos após a data do documento.
                'dataLimiteDocumentos' => Carbon::parse($dados['data_documento'])->addYears(20),
                'listaDocumentosAnexos' => json_encode([
                    'documentos' => $documentos,
                    'responsavel_preenchimento' => $dados['responsavel_preenchimento'],
                    'responsavel_egresso' => $dados['responsavel_egresso'],
                    'responsavel_telefone' => $dados['responsavel_telefone'],
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'statusDocs' => 'RECEBIDO',
                'egresso_id' => $egresso->id,
                'coordenador_id' => $request->user()->possuiTipo('COORDENADOR') ? $request->user()->id : null,
            ]);

            $acolhido->update(['status' => 'EGRESSO']);
        });

        return redirect()->route('egresso')->with('status', 'Egresso cadastrado com sucesso.');
    }
}
