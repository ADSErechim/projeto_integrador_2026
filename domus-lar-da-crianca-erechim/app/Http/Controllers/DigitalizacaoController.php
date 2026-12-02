<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Models\DocumentoDigitalizado;
use App\Services\AcervoDigitalizado;
use App\Services\AuditRecorder;
use App\Services\CatalogoDocumentos;
use App\Support\Cpf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Envio e leitura dos documentos em papel digitalizados.
 *
 * O módulo existe principalmente para a implantação: a instituição tem um
 * acervo físico anterior ao sistema que precisa entrar sem ser redigitado.
 */
class DigitalizacaoController extends Controller
{
    public function __construct(
        private readonly AcervoDigitalizado $acervo,
        private readonly CatalogoDocumentos $catalogo,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /** Formulário de envio, com os últimos envios que o usuário pode ver. */
    public function create(): View
    {
        Gate::authorize('create', DocumentoDigitalizado::class);

        // Sem lista de acolhidos: o formulário localiza pelo CPF digitado.
        return view('digitalizacao', [
            'tipos' => config('documentos.digitalizacao.tipos'),
            // A tela usa esta lista para só consultar registros vinculáveis
            // dos tipos que o sistema de fato produz, poupando uma requisição
            // e explicando ao usuário por que o campo está indisponível.
            'tiposVinculaveis' => $this->catalogo->tipos(),
            'maxKilobytes' => (int) config('documentos.digitalizacao.max_kilobytes'),
            'extensoes' => config('documentos.digitalizacao.extensoes'),
            'ultimosEnvios' => $this->ultimosEnvios(),
        ]);
    }

    /**
     * Guarda o arquivo escaneado no acervo, ligado ao acolhido e, opcionalmente,
     * a um registro do sistema do mesmo tipo e do mesmo acolhido.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', DocumentoDigitalizado::class);

        $tipos = array_keys(config('documentos.digitalizacao.tipos'));
        $extensoes = config('documentos.digitalizacao.extensoes');

        $dados = $request->validate([
            'acolhido_cpf' => ['required', 'string', 'max:14'],
            'tipo' => ['required', 'string', 'in:' . implode(',', $tipos)],
            'registro_id' => ['nullable', 'integer'],
            'descricao' => ['nullable', 'string', 'max:255'],
            'data_documento' => ['nullable', 'date', 'before_or_equal:today'],
            'arquivo' => [
                'required',
                'file',
                'mimes:' . implode(',', $extensoes),
                'max:' . (int) config('documentos.digitalizacao.max_kilobytes'),
            ],
        ], [
            'acolhido_cpf.required' => 'Informe o CPF do acolhido a que o documento pertence.',
            'tipo.required' => 'Selecione o tipo de documento.',
            'arquivo.required' => 'Escolha o arquivo digitalizado.',
            'arquivo.mimes' => 'O arquivo precisa ser PDF, JPG ou PNG.',
            'arquivo.max' => 'O arquivo excede o tamanho máximo permitido.',
            'data_documento.before_or_equal' => 'A data do documento não pode ser futura.',
        ]);

        $acolhido = $this->localizarPorCpf($dados['acolhido_cpf']);

        if ($acolhido === null) {
            return back()
                ->withErrors(['acolhido_cpf' => 'Acolhido não encontrado para o CPF informado.'])
                ->withInput();
        }

        // Um registro informado precisa existir E pertencer ao acolhido
        // escolhido: sem essa checagem, um id trocado na requisição anexaria o
        // escaneado de uma criança aos registros de outra.
        $registroId = $this->validarVinculo($dados['tipo'], $dados['registro_id'] ?? null, $acolhido->id);

        if ($registroId === false) {
            return back()
                ->withErrors(['registro_id' => 'O registro informado não existe ou não pertence a este acolhido.'])
                ->withInput();
        }

        $documento = $this->acervo->armazenar($request->file('arquivo'), [
            'acolhido_id' => $acolhido->id,
            'tipo' => $dados['tipo'],
            'registro_id' => $registroId,
            'descricao' => $dados['descricao'] ?? null,
            'dataDocumento' => $dados['data_documento'] ?? null,
        ], $request->user());

        $this->auditoria->recordExternalChange(
            subjectType: DocumentoDigitalizado::class,
            subjectId: $documento->id,
            event: 'documento_digitalizado',
            newValues: [
                'acolhido_id' => $documento->acolhido_id,
                'tipo' => $documento->tipo,
                'registro_id' => $documento->registro_id,
                'bytes' => $documento->bytes,
                'hashArquivo' => $documento->hashArquivo,
            ],
            category: 'digitalizacao',
        );

        return redirect()
            ->route('digitalizacao')
            ->with('status', 'Documento digitalizado anexado com sucesso.');
    }

    /**
     * Entrega o arquivo. Nunca há URL direta: o disco é privado e o acesso
     * passa por aqui, que aplica a Policy antes de servir qualquer byte.
     */
    public function download(DocumentoDigitalizado $documento): StreamedResponse
    {
        Gate::authorize('view', $documento);

        abort_unless($this->acervo->existe($documento), 404, 'O arquivo digitalizado não está mais no acervo.');

        $this->auditoria->recordExternalChange(
            subjectType: DocumentoDigitalizado::class,
            subjectId: $documento->id,
            event: 'digitalizado_exportado',
            newValues: ['tipo' => $documento->tipo, 'acolhido_id' => $documento->acolhido_id],
            category: 'exportacao',
        );

        return Storage::disk($this->acervo->nomeDisco())
            ->download($documento->caminho, $documento->nomeDownload());
    }

    /**
     * Registros do acolhido disponíveis para vínculo, consultados pela tela
     * quando o usuário escolhe acolhido e tipo.
     *
     * @return array<int, array{id: int, rotulo: string}>
     */
    public function registrosVinculaveis(Request $request): array
    {
        Gate::authorize('create', DocumentoDigitalizado::class);

        $dados = $request->validate([
            'cpf' => ['required', 'string', 'max:14'],
            'tipo' => ['required', 'string', 'in:' . implode(',', array_keys(config('documentos.digitalizacao.tipos')))],
        ]);

        $acolhido = $this->localizarPorCpf($dados['cpf']);

        // CPF sem correspondência devolve lista vazia, e não erro: a tela
        // ainda está sendo preenchida e o usuário pode estar digitando.
        if ($acolhido === null) {
            return [];
        }

        // Tipos sem formulário no sistema não têm registro a que vincular: o
        // esquema os modela, mas nada os cria. O catálogo também não sabe
        // carregá-los, por não existir template de emissão para eles.
        if (! $this->vinculavel($dados['tipo'])) {
            return [];
        }

        return $this->catalogo->registros($dados['tipo'])
            ->filter(fn ($registro): bool => $this->catalogo->acolhidoId($registro) === $acolhido->id)
            ->map(fn ($registro): array => [
                'id' => (int) $registro->getKey(),
                'rotulo' => $this->catalogo->montar($dados['tipo'], $registro)->opcoes['referencia'],
            ])
            ->values()
            ->all();
    }

    /**
     * Informa se a tag corresponde a um tipo que o sistema realmente produz
     * e que, portanto, pode receber vínculo com um registro existente.
     *
     * O catálogo é a autoridade porque só conhece os tipos com template de
     * emissão — exatamente os que possuem formulário no sistema. Os demais
     * existem apenas no esquema e nunca terão registro a que apontar.
     */
    private function vinculavel(string $tipo): bool
    {
        return in_array($tipo, $this->catalogo->tipos(), true);
    }

    /**
     * Localiza o acolhido pelo CPF informado no formulário.
     *
     * A comparação é feita em PHP porque a coluna guarda o CPF com pontuação
     * em registros antigos e sem pontuação nos novos — mesmo critério dos
     * demais formulários.
     */
    private function localizarPorCpf(string $cpf): ?Acolhido
    {
        $normalizado = Cpf::normalizar($cpf);

        if (! Cpf::ehValido($normalizado)) {
            return null;
        }

        return Acolhido::query()->get(['id', 'nome', 'cpf'])->first(
            static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === $normalizado
        );
    }

    /**
     * @return int|null|false  Identificador validado, null quando não há
     *                         vínculo, false quando o vínculo é inválido.
     */
    private function validarVinculo(string $tipo, ?int $registroId, int $acolhidoId): int|null|false
    {
        if ($registroId === null) {
            return null;
        }

        // Vínculo informado para tipo que não possui registros no sistema é
        // sempre inválido — não há o que apontar, e aceitá-lo gravaria uma
        // referência sem destino.
        if (! $this->vinculavel($tipo)) {
            return false;
        }

        $registro = $this->catalogo->registros($tipo, $registroId)->first();

        if ($registro === null || $this->catalogo->acolhidoId($registro) !== $acolhidoId) {
            return false;
        }

        return $registroId;
    }

    /**
     * Últimos envios que o usuário tem permissão de ver.
     *
     * A Policy é aplicada depois da consulta, e não dentro dela: a regra
     * depende do registro vinculado a cada linha e não se traduz em WHERE.
     *
     * @return \Illuminate\Support\Collection<int, DocumentoDigitalizado>
     */
    private function ultimosEnvios()
    {
        return DocumentoDigitalizado::query()
            ->with(['acolhido:id,nome', 'remetente:id,nome'])
            ->orderByDesc('enviadoEm')
            ->limit(40)
            ->get()
            ->filter(static fn (DocumentoDigitalizado $documento): bool => Gate::allows('view', $documento))
            ->take(10)
            ->values();
    }
}
