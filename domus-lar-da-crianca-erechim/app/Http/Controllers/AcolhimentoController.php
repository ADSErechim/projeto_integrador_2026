<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Models\FichaAcolhimento;
use App\Models\Responsavel;
use App\Support\Cpf;
use App\Support\TextoRico;
use App\Rules\TextoRicoTamanho;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ficha de acolhimento: o registro da chegada da criança à instituição.
 *
 * Um único envio cria o acolhido, a ficha e os responsáveis familiares. O
 * acolhimento é feito pela equipe social e pela coordenação; o psicólogo lê a
 * ficha pela busca, mas não a cadastra (ver FichaAcolhimentoPolicy).
 */
class AcolhimentoController extends Controller
{
    /**
     * Formulário em abas. As duas Policies são conferidas porque o envio cria
     * os dois registros.
     */
    public function create(): View
    {
        Gate::authorize('create', Acolhido::class);
        Gate::authorize('create', FichaAcolhimento::class);

        return view('acolhimento');
    }

    /**
     * Valida e grava o acolhimento numa única transação.
     *
     * O CPF do acolhido é a chave de localização em todos os outros formulários,
     * por isso é obrigatório, validado pelos dígitos verificadores e único.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Acolhido::class);
        Gate::authorize('create', FichaAcolhimento::class);

        $dados = $request->validate([
            'data_acolhimento' => ['required', 'date'],
            'horario_acolhimento' => ['required', 'date_format:H:i'],
            'encaminhado_nome' => ['required', 'string', 'max:255'],
            'encaminhado_cargo' => ['required', 'string', 'max:255'],
            'encaminhado_orgao' => ['required', Rule::in(array_keys(FichaAcolhimento::ORGAOS_ORIGEM))],
            // Quem recebeu a criança, que nem sempre é quem digita a ficha.
            // Quem digitou fica em assistente_social_id.
            'servidor_nome' => ['required', 'string', 'max:255'],
            'servidor_cargo' => ['required', 'string', 'max:255'],
            'motivo_acolhimento' => ['bail', 'required', 'string', 'max:50000'],
            'acolhido_responsavel' => ['required', 'string', 'max:255'],
            'acolhido_nome' => ['required', 'string', 'max:255'],
            'acolhido_cpf' => ['required', 'string'],
            'acolhido_nascimento' => ['required', 'date', 'before_or_equal:today'],
            'acolhido_sexo' => ['required', Rule::in(array_keys(Acolhido::SEXOS))],
            // A idade não é enviada pelo formulário: é calculada na tela para
            // leitura e recalculada aqui a partir da data de nascimento.
            'acolhido_processo' => ['nullable', 'string', 'max:255'],
            // Situação jurídica e condições físicas na chegada. As faixas de
            // peso e altura espelham val-peso e val-altura de validacao.js.
            'acolhido_situacao_juridica' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
            'acolhido_peso' => ['required', 'numeric', 'between:1,150'],
            'acolhido_altura' => ['required', 'numeric', 'between:0.3,2.5'],
            'acolhido_condicoes' => ['bail', 'required', 'string', 'max:50000'],
            'acolhido_cor' => ['required', 'string', 'max:100'],
            'acolhido_religiao' => ['nullable', 'string', Rule::in(FichaAcolhimento::RELIGIOES)],
            'acolhido_escola' => ['nullable', 'string', 'max:255'],
            'acolhido_vestimenta' => ['bail', 'nullable', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
            'acolhido_tatuagem' => ['required', 'boolean'],
            'acolhido_piercing' => ['required', 'boolean'],
            'acolhido_cicatriz' => ['required', 'boolean'],
            'acolhido_contatos_externos' => ['bail', 'nullable', 'string', 'max:50000'],
            'mae_nome' => ['required', 'string', 'max:255'],
            'mae_telefone' => ['nullable', 'string', 'max:255'],
            'mae_endereco' => ['nullable', 'string', 'max:255'],
            'pai_nome' => ['nullable', 'string', 'max:255'],
            'pai_telefone' => ['nullable', 'string', 'max:255'],
            'pai_endereco' => ['nullable', 'string', 'max:255'],
            'outro_nome' => ['nullable', 'string', 'max:255'],
            'outro_vinculo' => ['nullable', 'string', 'max:255'],
            'outro_telefone' => ['nullable', 'string', 'max:255'],
            'outro_endereco' => ['nullable', 'string', 'max:255'],
            'documentos' => ['nullable', 'array'],
            ...$this->regrasDocumentos(),
        ], [
            'documentos.*.observacao.required_if_accepted' => 'Informe o número ou a observação do documento marcado como entregue.',
        ]);

        foreach (['motivo_acolhimento', 'acolhido_situacao_juridica', 'acolhido_condicoes', 'acolhido_vestimenta', 'acolhido_contatos_externos'] as $campoTexto) {
            if (isset($dados[$campoTexto])) {
                $dados[$campoTexto] = TextoRico::sanitizar($dados[$campoTexto]);
            }
        }

        $cpf = Cpf::normalizar($dados['acolhido_cpf']);
        if (! Cpf::ehValido($cpf)) {
            return back()->withErrors(['acolhido_cpf' => 'Informe um CPF válido para o acolhido.'])->withInput();
        }

        if (Acolhido::query()->where('cpf', $cpf)->exists()) {
            return back()->withErrors(['acolhido_cpf' => 'Este CPF já está cadastrado.'])->withInput();
        }

        // Acolhido, ficha e responsáveis formam um único cadastro e não devem ficar parcialmente gravados.
        DB::transaction(function () use ($dados, $cpf, $request): void {
            $acolhido = Acolhido::query()->create([
                'nome' => $dados['acolhido_nome'],
                'sexo' => $dados['acolhido_sexo'],
                'cpf' => $cpf,
                'dataEntrada' => $dados['data_acolhimento'],
                'status' => 'ATIVO',
            ]);

            FichaAcolhimento::query()->create([
                'dataAcolhimento' => $dados['data_acolhimento'],
                'horarioAcolhimento' => $dados['horario_acolhimento'],
                'encaminhadoPorNome' => $dados['encaminhado_nome'],
                'encaminhadoPorCargo' => $dados['encaminhado_cargo'],
                'servidorResponsavel' => $dados['servidor_nome'],
                'servidorCargo' => $dados['servidor_cargo'],
                'motivoAcolhimento' => $dados['motivo_acolhimento'],
                'responsavelEntrada' => $dados['acolhido_responsavel'],
                'documentosEntregues' => $this->documentosEntregues($dados['documentos'] ?? []),
                'dataNascimento' => $dados['acolhido_nascimento'],
                'escola' => $dados['acolhido_escola'] ?? null,
                // Recalcula a idade pela data de nascimento em vez de confiar no valor opcional do formulário.
                'idade' => Carbon::parse($dados['acolhido_nascimento'])->age,
                'tatuagem' => (bool) $dados['acolhido_tatuagem'],
                'religiao' => $dados['acolhido_religiao'] ?? null,
                'cor' => $dados['acolhido_cor'],
                'piercing' => (bool) $dados['acolhido_piercing'],
                'cicatriz' => (bool) $dados['acolhido_cicatriz'],
                'vestimenta' => $dados['acolhido_vestimenta'] ?? null,
                'contatosMundoExterno' => $dados['acolhido_contatos_externos'] ?? null,
                'numeroProcessoJudicial' => $dados['acolhido_processo'] ?? null,
                'situacaoJuridica' => $dados['acolhido_situacao_juridica'],
                'peso' => (float) $dados['acolhido_peso'],
                'altura' => (float) $dados['acolhido_altura'],
                'condicoesAcolhimento' => $dados['acolhido_condicoes'],
                'orgaoOrigem' => $dados['encaminhado_orgao'],
                'acolhido_id' => $acolhido->id,
                'assistente_social_id' => $request->user()->id,
            ]);

            // A mãe é obrigatória; pai e outro responsável só entram quando há nome informado.
            $responsaveis = [
                ['nomeCompleto' => $dados['mae_nome'], 'telefone' => $dados['mae_telefone'] ?? null, 'endereco' => $dados['mae_endereco'] ?? null, 'grauParentesco' => 'Mãe'],
            ];

            if (! empty($dados['pai_nome'])) {
                $responsaveis[] = ['nomeCompleto' => $dados['pai_nome'], 'telefone' => $dados['pai_telefone'] ?? null, 'endereco' => $dados['pai_endereco'] ?? null, 'grauParentesco' => 'Pai'];
            }
            if (! empty($dados['outro_nome'])) {
                $responsaveis[] = ['nomeCompleto' => $dados['outro_nome'], 'telefone' => $dados['outro_telefone'] ?? null, 'endereco' => $dados['outro_endereco'] ?? null, 'grauParentesco' => $dados['outro_vinculo'] ?? 'Outro'];
            }

            foreach ($responsaveis as $responsavel) {
                Responsavel::query()->create($responsavel + [
                    'acolhido_id' => $acolhido->id,
                    'tipo_responsavel' => 'FAMILIAR',
                ]);
            }
        });

        return redirect()->route('acolhimento')->with('status', 'Acolhimento cadastrado com sucesso.');
    }

    /**
     * Regras da aba de documentação, uma dupla por item.
     *
     * A observação só é exigida quando o item vem marcado como entregue —
     * mesma regra de data-requer-se-marcado no navegador.
     *
     * @return array<string, array<int, string>>
     */
    private function regrasDocumentos(): array
    {
        $regras = [];

        foreach (array_keys(FichaAcolhimento::DOCUMENTOS_ENTREGUES) as $chave) {
            $regras["documentos.{$chave}.entregue"] = ['nullable', 'boolean'];
            $regras["documentos.{$chave}.observacao"] = ['nullable', 'string', 'max:255', "required_if_accepted:documentos.{$chave}.entregue"];
        }

        return $regras;
    }

    /**
     * Grava os dez itens, marcados ou não: a ficha precisa mostrar o que
     * faltou tanto quanto o que foi entregue. Chaves fora da lista são
     * descartadas pela validação, que só conhece as de DOCUMENTOS_ENTREGUES.
     *
     * @param  array<string, array{entregue?: mixed, observacao?: string|null}>  $enviados
     * @return array<string, array{entregue: bool, observacao: string|null}>
     */
    private function documentosEntregues(array $enviados): array
    {
        $documentos = [];

        foreach (array_keys(FichaAcolhimento::DOCUMENTOS_ENTREGUES) as $chave) {
            $observacao = trim((string) ($enviados[$chave]['observacao'] ?? ''));

            $documentos[$chave] = [
                'entregue' => (bool) ($enviados[$chave]['entregue'] ?? false),
                'observacao' => $observacao === '' ? null : $observacao,
            ];
        }

        return $documentos;
    }
}
