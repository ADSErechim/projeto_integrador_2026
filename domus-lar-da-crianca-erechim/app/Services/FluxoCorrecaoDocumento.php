<?php

namespace App\Services;

use App\Models\Acolhido;
use App\Models\AcompanhamentoPsicologico;
use App\Models\DocumentoGerado;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\NotificacaoSistema;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Support\Cpf;
use App\Support\FormatoDocumento;
use App\Support\TextoRico;
use App\Rules\TextoRicoTamanho;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Serviço central do fluxo de revisão, comentários e edição de documentos.
 *
 * Responsabilidades explicadas de forma simples:
 * 1. Montar a lista de campos de cada documento mostrando SOMENTE o que foi
 *    preenchido originalmente no cadastro (com chave única para comentários e edição).
 * 2. Validar e salvar as alterações feitas pelo dono do documento.
 * 3. Criar notificações internas no sistema para avisar o autor ou o coordenador.
 */
class FluxoCorrecaoDocumento
{
    public function __construct(
        private readonly AuditRecorder $auditoria,
    ) {
    }

    private function campoTextoRico(string $chave): bool
    {
        return in_array($chave, [
            'situacaoJuridica', 'motivoAcolhimento', 'condicoesAcolhimento',
            'contatosMundoExterno', 'vestimenta', 'objetivoVisita', 'anotacoes',
            'egresso_doc_outros_texto_livre', 'tema', 'relato', 'encaminhamentos',
        ], true);
    }

    /**
     * Busca o registro do documento no banco com os relacionamentos necessários.
     */
    public function localizarRegistro(string $tipo, int $registro): object
    {
        return match ($tipo) {
            'acolhimento' => FichaAcolhimento::query()->with('acolhido.responsaveis')->findOrFail($registro),
            'visita' => VisitaDomiciliar::query()->with('acolhido')->findOrFail($registro),
            'egresso' => Egresso::query()->with(['acolhido', 'fichaDocumentos'])->findOrFail($registro),
            'acompanhamento_psicologico' => AcompanhamentoPsicologico::query()->with(['acolhido', 'psicologo'])->findOrFail($registro),
        };
    }

    /**
     * Retorna o ID do acolhido dono daquele registro.
     */
    public function acolhidoId(object $model): ?int
    {
        return match (true) {
            $model instanceof FichaAcolhimento => $model->acolhido_id,
            $model instanceof VisitaDomiciliar => $model->idAcolhido,
            $model instanceof Egresso => $model->acolhido_id,
            $model instanceof AcompanhamentoPsicologico => $model->acolhido_id,
            default => null,
        };
    }

    /**
     * Retorna o ID do usuário que criou o documento (responsável legal pela edição).
     */
    public function autorId(object $model): ?int
    {
        return match (true) {
            $model instanceof FichaAcolhimento => $model->assistente_social_id ? (int) $model->assistente_social_id : null,
            $model instanceof VisitaDomiciliar => $model->assistente_social_id ? (int) $model->assistente_social_id : null,
            $model instanceof Egresso => $model->assistente_social_id ? (int) $model->assistente_social_id : null,
            $model instanceof AcompanhamentoPsicologico => $model->psicologo_id ? (int) $model->psicologo_id : null,
            default => null,
        };
    }

    /**
     * Retorna os grupos de campos do documento para exibição e edição.
     *
     * Regra importante: exibe apenas campos que já tinham valor preenchido
     * no momento do cadastro original.
     *
     * @return array<int, array{titulo: string, campos: array<int, array<string, mixed>>}>
     */
    public function camposDocumento(string $tipo, object $model): array
    {
        $grupos = match ($tipo) {
            'acolhimento' => $this->camposAcolhimento($model),
            'visita' => $this->camposVisita($model),
            'egresso' => $this->camposEgresso($model),
            'acompanhamento_psicologico' => $this->camposAcompanhamento($model),
        };

        // Filtra apenas campos que possuem valor preenchido anteriormente.
        return array_values(array_map(function (array $grupo): array {
            $grupo['campos'] = array_values(array_filter(
                $grupo['campos'],
                static fn (array $campo): bool => filled($campo['valor']) || $campo['valor'] === '0' || $campo['valor'] === 0
            ));

            return $grupo;
        }, $grupos));
    }

    /**
     * Valida e aplica as alterações enviadas pelo dono do documento.
     *
     * @param  array<string, mixed>  $dadosFormulario
     * @return array<int, string> Lista das chaves de campos que realmente mudaram.
     *
     * @throws ValidationException
     */
    public function atualizarDocumento(string $tipo, object $model, array $dadosFormulario, User $usuario): array
    {
        $grupos = $this->camposDocumento($tipo, $model);
        $camposEditaveis = collect($grupos)
            ->flatMap(static fn (array $g): array => $g['campos'])
            ->filter(static fn (array $c): bool => (bool) ($c['editavel'] ?? false))
            ->keyBy('chave');

        // Monta regras de validação apenas para os campos editáveis exibidos no formulário
        $regras = [];
        $valoresAntigos = [];
        foreach ($camposEditaveis as $chave => $campo) {
            // Só valida campos que realmente vieram na requisição (mantém compatibilidade com campos exibidos)
            if (array_key_exists($chave, $dadosFormulario)) {
                $regras[$chave] = $this->regrasCampo($tipo, $chave);
                $valoresAntigos[$chave] = (string) ($campo['valor'] ?? '');
            }
        }

        $validador = Validator::make($dadosFormulario, $regras);
        if ($validador->fails()) {
            throw new ValidationException($validador);
        }

        $validados = $validador->validated();
        foreach ($validados as $chave => $valor) {
            if ($this->campoTextoRico($chave) && $valor !== null) {
                $validados[$chave] = TextoRico::sanitizar($valor);
            }
        }

        $camposAlterados = [];

        DB::transaction(function () use ($tipo, $model, $validados, $valoresAntigos, &$camposAlterados): void {
            match ($tipo) {
                'acolhimento' => $this->aplicarAlteracoesAcolhimento($model, $validados),
                'visita' => $this->aplicarAlteracoesVisita($model, $validados),
                'egresso' => $this->aplicarAlteracoesEgresso($model, $validados),
                'acompanhamento_psicologico' => $this->aplicarAlteracoesAcompanhamento($model, $validados),
            };

            foreach ($validados as $chave => $novoValor) {
                $antes = $valoresAntigos[$chave] ?? '';
                $depois = (string) ($novoValor ?? '');
                if ($this->campoTextoRico($chave)) {
                    $antes = TextoRico::paraEdicao($antes);
                    $depois = TextoRico::paraEdicao($depois);
                }

                if ($antes !== $depois) {
                    $camposAlterados[] = $chave;
                }
            }
        });

        // Registra um evento resumido de edição no log de auditoria (os campos dos modelos
        // também são gravados automaticamente pelo AuditObserver com proteção de sigilo).
        if ($camposAlterados !== []) {
            $this->auditoria->recordExternalChange(
                subjectType: $model::class,
                subjectId: $model->getKey(),
                event: 'documento_editado',
                oldValues: null,
                newValues: ['campos_alterados' => $camposAlterados],
                userId: $usuario->id,
                category: 'documentos.update',
            );
        }

        return $camposAlterados;
    }

    /**
     * Cria uma notificação interna para o usuário destinatário.
     */
    public function notificarUsuario(
        int $usuarioId,
        ?int $remetenteId,
        string $tipo,
        string $titulo,
        string $mensagem,
        string $urlDestino,
    ): NotificacaoSistema {
        return NotificacaoSistema::query()->create([
            'usuario_id' => $usuarioId,
            'remetente_id' => $remetenteId,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'url_destino' => $urlDestino,
        ]);
    }

    /**
     * Invalida todas as versões PDF vigentes deste registro após uma edição.
     *
     * O arquivo antigo permanece no acervo como histórico, mas deixa de ser
     * reutilizado enquanto uma nova versão não é emitida pela próxima exportação.
     */
    public function invalidarVersoesPdf(string $tipo, int $registroId): void
    {
        if (! Schema::hasTable('DocumentoGerado')) {
            return;
        }

        DocumentoGerado::query()
            ->doRegistro($tipo, $registroId)
            ->vigentes()
            ->update(['vigente' => false]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function camposAcolhimento(FichaAcolhimento $ficha): array
    {
        $acolhido = $ficha->acolhido;
        $responsaveis = $acolhido?->responsaveis ?? collect();
        $responsavel = static fn (string $parentesco) => $responsaveis->first(
            static fn ($item): bool => mb_strtolower((string) $item->grauParentesco) === mb_strtolower($parentesco)
        );
        $mae = $responsavel('Mãe');
        $pai = $responsavel('Pai');
        $outro = $responsaveis->first(static fn ($item): bool => ! in_array(mb_strtolower((string) $item->grauParentesco), ['mãe', 'mae', 'pai'], true));

        return [
            $this->grupo('Acolhimento', [
                $this->campo('dataAcolhimento', 'Data do Acolhimento', $ficha->dataAcolhimento?->format('Y-m-d'), 'date'),
                $this->campo('horarioAcolhimento', 'Horário', $ficha->horarioAcolhimento ? substr((string) $ficha->horarioAcolhimento, 0, 5) : null, 'time'),
                $this->campo('encaminhadoPorNome', 'Encaminhado por', $ficha->encaminhadoPorNome),
                $this->campo('encaminhadoPorCargo', 'Profissão/Cargo de quem encaminhou', $ficha->encaminhadoPorCargo),
                $this->campo('orgaoOrigem', 'Órgão de Origem', $ficha->orgaoOrigem, 'select', FichaAcolhimento::ORGAOS_ORIGEM, FichaAcolhimento::ORGAOS_ORIGEM[$ficha->orgaoOrigem ?? ''] ?? $ficha->orgaoOrigem),
                $this->campo('servidorResponsavel', 'Servidor Responsável', $ficha->servidorResponsavel),
                $this->campo('servidorCargo', 'Cargo do Servidor', $ficha->servidorCargo),
                $this->campo('numeroProcessoJudicial', 'Número do Processo', $ficha->numeroProcessoJudicial),
                $this->campo('motivoAcolhimento', 'Motivo do Acolhimento', $ficha->motivoAcolhimento, 'textarea'),
            ]),
            $this->grupo('Situação Jurídica e Condições Físicas', [
                $this->campo('situacaoJuridica', 'Situação Jurídica', $ficha->situacaoJuridica, 'textarea'),
                $this->campo('peso', 'Peso (kg)', $ficha->peso !== null ? (string) $ficha->peso : null, 'number'),
                $this->campo('altura', 'Altura (m)', $ficha->altura !== null ? (string) $ficha->altura : null, 'number'),
                $this->campo('condicoesAcolhimento', 'Condições do acolhimento', $ficha->condicoesAcolhimento, 'textarea'),
            ]),
            $this->grupo('Identificação do Acolhido(a)', [
                $this->campo('acolhido_nome', 'Nome', $acolhido?->nome),
                $this->campo('acolhido_cpf', 'CPF', Cpf::formatar($acolhido?->cpf), 'text', null, null, false),
                $this->campo('dataNascimento', 'Data de Nascimento', $ficha->dataNascimento?->format('Y-m-d'), 'date'),
                $this->campo('acolhido_sexo', 'Sexo', $acolhido?->sexo, 'select', Acolhido::SEXOS, Acolhido::SEXOS[$acolhido?->sexo ?? ''] ?? null),
                $this->campo('idade_calculada', 'Idade na entrada', strip_tags(FormatoDocumento::idade($ficha->dataNascimento, $ficha->dataAcolhimento)), 'text', null, null, false),
                $this->campo('cor', 'Cor/Raça', $ficha->cor),
                $this->campo('religiao', 'Religião', $ficha->religiao, 'select', array_combine(FichaAcolhimento::RELIGIOES, FichaAcolhimento::RELIGIOES)),
                $this->campo('escola', 'Escola', $ficha->escola),
                $this->campo('responsavelEntrada', 'Responsável na entrada', $ficha->responsavelEntrada),
                $this->campo('vestimenta', 'Vestimenta e pertences', $ficha->vestimenta, 'textarea'),
                $this->campo('tatuagem', 'Tatuagem', $ficha->tatuagem !== null ? ($ficha->tatuagem ? '1' : '0') : null, 'boolean', ['1' => 'Sim', '0' => 'Não'], $this->simNao($ficha->tatuagem)),
                $this->campo('piercing', 'Piercing', $ficha->piercing !== null ? ($ficha->piercing ? '1' : '0') : null, 'boolean', ['1' => 'Sim', '0' => 'Não'], $this->simNao($ficha->piercing)),
                $this->campo('cicatriz', 'Cicatriz', $ficha->cicatriz !== null ? ($ficha->cicatriz ? '1' : '0') : null, 'boolean', ['1' => 'Sim', '0' => 'Não'], $this->simNao($ficha->cicatriz)),
                $this->campo('contatosMundoExterno', 'Contatos com mundo externo', $ficha->contatosMundoExterno, 'textarea'),
            ]),
            $this->grupo('Dados Familiares e Vínculos', [
                $this->campo('mae_nome', 'Mãe', $mae?->nomeCompleto),
                $this->campo('mae_telefone', 'Telefone da mãe', $mae?->telefone),
                $this->campo('mae_endereco', 'Endereço da mãe', $mae?->endereco),
                $this->campo('pai_nome', 'Pai', $pai?->nomeCompleto),
                $this->campo('pai_telefone', 'Telefone do pai', $pai?->telefone),
                $this->campo('pai_endereco', 'Endereço do pai', $pai?->endereco),
                $this->campo('outro_nome', 'Outro familiar/responsável', $outro?->nomeCompleto),
                $this->campo('outro_vinculo', 'Vínculo', $outro?->grauParentesco),
                $this->campo('outro_telefone', 'Telefone', $outro?->telefone),
                $this->campo('outro_endereco', 'Endereço', $outro?->endereco),
            ]),
            $this->grupo('Documentação e Contas Entregues', collect(FichaAcolhimento::DOCUMENTOS_ENTREGUES)
                ->filter(static fn (string $rotulo, string $chave): bool => isset($ficha->documentosEntregues[$chave]))
                ->map(function (string $rotulo, string $chave) use ($ficha): array {
                    $item = $ficha->documentosEntregues[$chave];
                    $valor = $this->simNao((bool) ($item['entregue'] ?? false));
                    $texto = filled($item['observacao'] ?? null) ? "{$valor} — {$item['observacao']}" : $valor;

                    return $this->campo("doc_{$chave}", $rotulo, $texto, 'text', null, null, false);
                })
                ->values()
                ->all()),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function camposVisita(VisitaDomiciliar $visita): array
    {
        return [
            $this->grupo('Formulário de Acompanhamento', [
                $this->campo('acolhido_nome', 'Acolhido', $visita->acolhido?->nome, 'text', null, null, false),
                $this->campo('acolhido_cpf', 'CPF', Cpf::formatar($visita->acolhido?->cpf), 'text', null, null, false),
                $this->campo('familiarEntrevistado', 'Familiares Entrevistados', $visita->familiarEntrevistado),
                $this->campo('endereco', 'Endereço da Visita', $visita->endereco),
                $this->campo('objetivoVisita', 'Objetivo da Visita', $visita->objetivoVisita, 'textarea'),
                $this->campo('dataVisita', 'Data da Visita', $visita->dataVisita?->format('Y-m-d'), 'date'),
                $this->campo('horario', 'Horário', $visita->horario?->format('H:i'), 'time'),
                $this->campo('profissionais', 'Profissionais Participantes', $visita->profissionais),
                $this->campo('anotacoes', 'Relato / Observações', $visita->anotacoes, 'textarea'),
            ]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function camposEgresso(Egresso $egresso): array
    {
        $ficha = $egresso->fichaDocumentos;
        $dadosFicha = json_decode((string) $ficha?->listaDocumentosAnexos, true) ?: [];
        $documentos = $dadosFicha['documentos'] ?? [];

        return [
            $this->grupo('Identificação do Acolhido(a)', [
                $this->campo('acolhido_nome', 'Acolhido', $egresso->acolhido?->nome, 'text', null, null, false),
                $this->campo('acolhido_cpf', 'CPF', Cpf::formatar($egresso->acolhido?->cpf), 'text', null, null, false),
                $this->campo('dataEgresso', 'Data do Egresso', $egresso->dataEgresso?->format('Y-m-d'), 'date'),
                $this->campo('numeroOficialJudicial', 'Número Judicial', $egresso->numeroOficialJudicial),
                $this->campo('motivoSaida', 'Motivo da Saída', $egresso->motivoSaida, 'select', array_combine(Egresso::MOTIVOS_SAIDA, Egresso::MOTIVOS_SAIDA)),
            ]),
            $this->grupo('Documentos Pessoais e Outros', collect($documentos)->map(
                fn ($valor, $chave): array => $this->campo(
                    "egresso_doc_{$chave}",
                    str_replace('_', ' ', ucfirst((string) $chave)),
                    is_scalar($valor) ? (string) $valor : json_encode($valor, JSON_UNESCAPED_UNICODE),
                    $chave === 'outros_texto_livre' ? 'textarea' : 'text',
                    null,
                    null,
                    $chave === 'outros_texto_livre'
                )
            )->values()->all()),
            $this->grupo('Responsáveis e Arquivamento', [
                $this->campo('responsavel_preenchimento', 'Responsável pelo Preenchimento', $dadosFicha['responsavel_preenchimento'] ?? null),
                $this->campo('responsavel_egresso', 'Responsável pelo Egresso', $dadosFicha['responsavel_egresso'] ?? null),
                $this->campo('responsavel_telefone', 'Telefone', $dadosFicha['responsavel_telefone'] ?? null),
                $this->campo('data_documento', 'Data do Documento', $ficha?->dataArquivamento?->format('Y-m-d'), 'date'),
            ]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function camposAcompanhamento(AcompanhamentoPsicologico $acompanhamento): array
    {
        return [
            $this->grupo('Registro de Sessão', [
                $this->campo('acolhido_nome', 'Acolhido', $acompanhamento->acolhido?->nome, 'text', null, null, false),
                $this->campo('acolhido_cpf', 'CPF', Cpf::formatar($acompanhamento->acolhido?->cpf), 'text', null, null, false),
                $this->campo('dataSessao', 'Data da Sessão', $acompanhamento->dataSessao?->format('Y-m-d'), 'date'),
                $this->campo('horario', 'Horário', $acompanhamento->horario ? substr((string) $acompanhamento->horario, 0, 5) : null, 'time'),
                $this->campo('modalidade', 'Modalidade', $acompanhamento->modalidade, 'select', array_combine(AcompanhamentoPsicologico::MODALIDADES, AcompanhamentoPsicologico::MODALIDADES)),
                $this->campo('tema', 'Tema / Objetivo', $acompanhamento->tema, 'textarea'),
                $this->campo('psicologo_nome', 'Psicólogo(a) responsável', $acompanhamento->psicologo?->nome, 'text', null, null, false),
                $this->campo('relato', 'Relato da Sessão', $acompanhamento->relato, 'textarea'),
                $this->campo('encaminhamentos', 'Encaminhamentos / Próximos Passos', $acompanhamento->encaminhamentos, 'textarea'),
            ]),
        ];
    }

    /**
     * Regras de validação por tipo e campo.
     *
     * @return array<int, mixed>
     */
    private function regrasCampo(string $tipo, string $chave): array
    {
        return match ($tipo) {
            'acolhimento' => match ($chave) {
                'dataAcolhimento' => ['required', 'date'],
                'horarioAcolhimento' => ['required', 'date_format:H:i'],
                'dataNascimento' => ['required', 'date', 'before_or_equal:today'],
                'orgaoOrigem' => ['required', Rule::in(array_keys(FichaAcolhimento::ORGAOS_ORIGEM))],
                'acolhido_sexo' => ['required', Rule::in(array_keys(Acolhido::SEXOS))],
                'peso' => ['required', 'numeric', 'between:1,150'],
                'altura' => ['required', 'numeric', 'between:0.3,2.5'],
                'religiao' => ['nullable', 'string', Rule::in(FichaAcolhimento::RELIGIOES)],
                'tatuagem', 'piercing', 'cicatriz' => ['required', 'boolean'],
                'situacaoJuridica', 'motivoAcolhimento', 'condicoesAcolhimento', 'contatosMundoExterno', 'vestimenta' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
                default => ['required', 'string', 'max:255'],
            },
            'visita' => match ($chave) {
                'dataVisita' => ['required', 'date'],
                'horario' => ['required', 'date_format:H:i'],
                'objetivoVisita' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
                'anotacoes' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(minimo: 20)],
                default => ['required', 'string', 'max:255'],
            },
            'egresso' => match ($chave) {
                'dataEgresso', 'data_documento' => ['required', 'date'],
                'motivoSaida' => ['required', 'string', Rule::in(Egresso::MOTIVOS_SAIDA)],
                'egresso_doc_outros_texto_livre' => ['bail', 'nullable', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
                default => ['required', 'string', 'max:255'],
            },
            'acompanhamento_psicologico' => match ($chave) {
                'dataSessao' => ['required', 'date', 'before_or_equal:today'],
                'horario' => ['required', 'date_format:H:i'],
                'modalidade' => ['required', 'string', Rule::in(AcompanhamentoPsicologico::MODALIDADES)],
                'tema' => ['bail', 'nullable', 'string', 'max:50000', new TextoRicoTamanho(maximo: 2000)],
                'relato' => ['bail', 'required', 'string', 'max:50000', new TextoRicoTamanho(minimo: 20)],
                'encaminhamentos' => ['bail', 'required', 'string', 'max:50000'],
                default => ['required', 'string', 'max:255'],
            },
            default => ['nullable', 'string'],
        };
    }

    private function aplicarAlteracoesAcolhimento(FichaAcolhimento $ficha, array $dados): void
    {
        $diretos = ['dataAcolhimento', 'horarioAcolhimento', 'encaminhadoPorNome', 'encaminhadoPorCargo',
            'orgaoOrigem', 'servidorResponsavel', 'servidorCargo', 'numeroProcessoJudicial',
            'motivoAcolhimento', 'situacaoJuridica', 'peso', 'altura', 'condicoesAcolhimento',
            'dataNascimento', 'cor', 'religiao', 'escola', 'responsavelEntrada', 'vestimenta',
            'tatuagem', 'piercing', 'cicatriz', 'contatosMundoExterno'];

        $payloadFicha = [];
        foreach ($diretos as $campo) {
            if (array_key_exists($campo, $dados)) {
                $payloadFicha[$campo] = in_array($campo, ['tatuagem', 'piercing', 'cicatriz'], true)
                    ? (bool) $dados[$campo]
                    : $dados[$campo];
            }
        }

        if (isset($dados['dataNascimento'])) {
            $payloadFicha['idade'] = Carbon::parse($dados['dataNascimento'])->age;
        }

        if ($payloadFicha !== []) {
            $ficha->update($payloadFicha);
        }

        // Atualiza dados básicos do acolhido vinculados à ficha
        $payloadAcolhido = [];
        if (array_key_exists('acolhido_nome', $dados)) {
            $payloadAcolhido['nome'] = $dados['acolhido_nome'];
        }
        if (array_key_exists('acolhido_sexo', $dados)) {
            $payloadAcolhido['sexo'] = $dados['acolhido_sexo'];
        }
        if (array_key_exists('dataAcolhimento', $dados)) {
            $payloadAcolhido['dataEntrada'] = $dados['dataAcolhimento'];
        }
        if ($payloadAcolhido !== [] && $ficha->acolhido) {
            $ficha->acolhido->update($payloadAcolhido);
        }

        // Atualiza responsáveis se alterados
        $this->atualizarResponsavel($ficha, 'Mãe', $dados, 'mae_');
        $this->atualizarResponsavel($ficha, 'Pai', $dados, 'pai_');
        $this->atualizarOutroResponsavel($ficha, $dados);
    }

    private function atualizarResponsavel(FichaAcolhimento $ficha, string $parentesco, array $dados, string $prefixo): void
    {
        $campos = [
            "{$prefixo}nome" => 'nomeCompleto',
            "{$prefixo}telefone" => 'telefone',
            "{$prefixo}endereco" => 'endereco',
        ];
        $payload = [];
        foreach ($campos as $chaveForm => $coluna) {
            if (array_key_exists($chaveForm, $dados)) {
                $payload[$coluna] = $dados[$chaveForm];
            }
        }
        if ($payload === [] || ! $ficha->acolhido) {
            return;
        }

        $resp = $ficha->acolhido->responsaveis->first(
            static fn (Responsavel $r): bool => mb_strtolower((string) $r->grauParentesco) === mb_strtolower($parentesco)
        );
        $resp?->update($payload);
    }

    private function atualizarOutroResponsavel(FichaAcolhimento $ficha, array $dados): void
    {
        $campos = [
            'outro_nome' => 'nomeCompleto',
            'outro_vinculo' => 'grauParentesco',
            'outro_telefone' => 'telefone',
            'outro_endereco' => 'endereco',
        ];
        $payload = [];
        foreach ($campos as $chaveForm => $coluna) {
            if (array_key_exists($chaveForm, $dados)) {
                $payload[$coluna] = $dados[$chaveForm];
            }
        }
        if ($payload === [] || ! $ficha->acolhido) {
            return;
        }

        $resp = $ficha->acolhido->responsaveis->first(
            static fn (Responsavel $r): bool => ! in_array(mb_strtolower((string) $r->grauParentesco), ['mãe', 'mae', 'pai'], true)
        );
        $resp?->update($payload);
    }

    private function aplicarAlteracoesVisita(VisitaDomiciliar $visita, array $dados): void
    {
        $payload = [];
        foreach (['familiarEntrevistado', 'endereco', 'objetivoVisita', 'dataVisita', 'profissionais', 'anotacoes'] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $payload[$campo] = $dados[$campo];
            }
        }

        if (array_key_exists('dataVisita', $dados) || array_key_exists('horario', $dados)) {
            $data = $dados['dataVisita'] ?? $visita->dataVisita?->format('Y-m-d');
            $hora = $dados['horario'] ?? $visita->horario?->format('H:i');
            if ($data && $hora) {
                $payload['horario'] = Carbon::createFromFormat('Y-m-d H:i', "{$data} {$hora}");
            }
        }

        if ($payload !== []) {
            $visita->update($payload);
        }
    }

    private function aplicarAlteracoesEgresso(Egresso $egresso, array $dados): void
    {
        $payloadEgresso = [];
        foreach (['dataEgresso', 'numeroOficialJudicial', 'motivoSaida'] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $payloadEgresso[$campo] = $dados[$campo];
            }
        }

        if (isset($dados['dataEgresso']) && $egresso->acolhido?->dataEntrada) {
            $payloadEgresso['tempoPermanenciaDias'] = Carbon::parse($egresso->acolhido->dataEntrada)
                ->diffInDays(Carbon::parse($dados['dataEgresso']));
        }

        if ($payloadEgresso !== []) {
            $egresso->update($payloadEgresso);
        }

        $ficha = $egresso->fichaDocumentos;
        if ($ficha !== null) {
            $json = json_decode((string) $ficha->listaDocumentosAnexos, true) ?: [];
            $mudouJson = false;
            foreach (['responsavel_preenchimento', 'responsavel_egresso', 'responsavel_telefone'] as $campoJson) {
                if (array_key_exists($campoJson, $dados)) {
                    $json[$campoJson] = $dados[$campoJson];
                    $mudouJson = true;
                }
            }
            if (array_key_exists('egresso_doc_outros_texto_livre', $dados)) {
                $json['documentos']['outros_texto_livre'] = $dados['egresso_doc_outros_texto_livre'];
                $mudouJson = true;
            }

            $payloadFicha = [];
            if ($mudouJson) {
                $payloadFicha['listaDocumentosAnexos'] = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
            if (array_key_exists('data_documento', $dados)) {
                $payloadFicha['dataArquivamento'] = $dados['data_documento'];
                $payloadFicha['dataLimiteDocumentos'] = Carbon::parse($dados['data_documento'])->addYears(20);
            }

            if ($payloadFicha !== []) {
                $ficha->update($payloadFicha);
            }
        }
    }

    private function aplicarAlteracoesAcompanhamento(AcompanhamentoPsicologico $acompanhamento, array $dados): void
    {
        $payload = [];
        foreach (['dataSessao', 'horario', 'modalidade', 'tema', 'relato', 'encaminhamentos'] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $payload[$campo] = $dados[$campo];
            }
        }

        if ($payload !== []) {
            $acompanhamento->update($payload);
        }
    }

    private function grupo(string $titulo, array $campos): array
    {
        return ['titulo' => $titulo, 'campos' => $campos];
    }

    /**
     * Monta a definição padronizada de cada campo para a tela.
     *
     * @param  array<string, string>|null  $opcoes
     * @return array<string, mixed>
     */
    private function campo(
        string $chave,
        string $rotulo,
        mixed $valor,
        string $tipo = 'text',
        ?array $opcoes = null,
        ?string $valorExibicao = null,
        bool $editavel = true,
    ): array {
        return [
            'chave' => $chave,
            'rotulo' => $rotulo,
            'valor' => $valor,
            'valor_exibicao' => $valorExibicao ?? $valor,
            'tipo' => $tipo,
            'opcoes' => $opcoes,
            'editavel' => $editavel,
        ];
    }

    private function simNao(?bool $valor): ?string
    {
        return $valor === null ? null : ($valor ? 'Sim' : 'Não');
    }
}
