<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Services\AuditRecorder;
use App\Services\CatalogoDocumentos;
use App\Services\DossieAcolhido;
use App\Services\EmissorDocumento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega os documentos institucionais em PDF.
 *
 * A autorização usa a ability "view" do registro de origem: quem enxerga o
 * documento na tela de consulta pode baixá-lo, e a coordenação enxerga tudo.
 * Não há regra de acesso própria do PDF — ele é o mesmo conteúdo da tela, em
 * outro formato, e duplicar a regra abriria espaço para as duas divergirem.
 */
class ExportacaoDocumentoController extends Controller
{
    public function __construct(
        private readonly CatalogoDocumentos $catalogo,
        private readonly EmissorDocumento $emissor,
        private readonly DossieAcolhido $dossie,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /**
     * PDF de um registro: reaproveita o arquivo do acervo ou emite um novo (ver
     * EmissorDocumento). Só tipos com template de emissão.
     */
    public function download(string $tipo, int $registro): StreamedResponse
    {
        abort_unless(in_array($tipo, $this->catalogo->tipos(), true), 404);

        $modelo = $this->localizar($tipo, $registro);
        Gate::authorize('view', $modelo);

        $emitido = $this->emissor->emitir($tipo, $modelo, request()->user());

        // O middleware de auditoria registra a requisição, mas não qual
        // documento saiu. Num PDF carimbado "uso restrito", é exatamente essa
        // a informação que precisa ficar registrada.
        $this->auditoria->recordExternalChange(
            subjectType: $modelo::class,
            subjectId: $registro,
            event: 'documento_exportado',
            newValues: [
                'protocolo' => $emitido->arquivo->protocolo,
                'documento_gerado_id' => $emitido->arquivo->id,
                'reaproveitado' => $emitido->reaproveitado,
            ],
            category: 'exportacao',
        );

        return Storage::disk($this->emissor->nomeDisco())
            ->download($emitido->arquivo->caminho, $emitido->nomeDownload);
    }

    /**
     * Empacota vários documentos do mesmo acolhido num ZIP.
     *
     * Serve o fluxo de egresso, em que o conjunto completo é entregue ou
     * arquivado de uma vez. Cada documento é autorizado individualmente
     * dentro do serviço: a seleção mistura tipos com regras diferentes.
     */
    public function dossie(Request $request, int $acolhido): BinaryFileResponse|RedirectResponse
    {
        $dados = $request->validate([
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['required', 'string'],
        ], [
            'documentos.required' => 'Selecione ao menos um documento para exportar.',
        ]);

        $modelo = Acolhido::query()->findOrFail($acolhido);
        $selecionados = $this->dossie->resolver($modelo, $dados['documentos']);

        try {
            $pacote = $this->dossie->montar($modelo, $selecionados, $request->user());
        } catch (RuntimeException $erro) {
            return back()->withErrors(['documentos' => $erro->getMessage()])->withInput();
        }

        $this->auditoria->recordExternalChange(
            subjectType: Acolhido::class,
            subjectId: $modelo->id,
            event: 'dossie_exportado',
            newValues: [
                'documentos_incluidos' => $pacote['incluidos'],
                'documentos_solicitados' => count($dados['documentos']),
            ],
            category: 'exportacao',
        );

        // deleteFileAfterSend remove o ZIP temporário assim que a resposta
        // termina; ele é descartável, porque os PDFs que o compõem já estão
        // guardados individualmente no acervo.
        return response()
            ->download($pacote['caminho'], $pacote['nome'])
            ->deleteFileAfterSend();
    }

    /**
     * Carrega o registro com as relações que o template consulta, para que a
     * renderização não dispare uma consulta por campo.
     */
    private function localizar(string $tipo, int $registro): Model
    {
        $modelo = $this->catalogo->registros($tipo, $registro)->first();

        abort_if($modelo === null, 404);

        return $modelo;
    }
}
