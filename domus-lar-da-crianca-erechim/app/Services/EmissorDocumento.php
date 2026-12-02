<?php

namespace App\Services;

use App\Models\DocumentoGerado;
use App\Models\User;
use App\Support\DocumentoEmitido;
use App\Support\DocumentoParaEmissao;
use App\Support\HashConteudo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Entrega o PDF de um registro, emitindo-o apenas quando necessário.
 *
 * A geração custa ~130 ms de CPU por documento, o que pesa num servidor
 * modesto com vários usuários; o acervo em disco existe para pagar esse custo
 * uma vez. A decisão entre reaproveitar e emitir é tomada pelo hash dos dados
 * de origem, e não por data: assim um registro alterado invalida o arquivo
 * sozinho, por qualquer caminho que a alteração tenha vindo. (A tela de
 * edição também aposenta a versão vigente na hora — ver
 * FluxoCorrecaoDocumento::invalidarVersoesPdf().)
 *
 * Versões superadas não são apagadas. Elas são o único meio de demonstrar o
 * que foi entregue à Vara numa data passada, e o acervo inteiro da instituição
 * cabe em poucas centenas de megabytes.
 */
class EmissorDocumento
{
    public function __construct(
        private readonly CatalogoDocumentos $catalogo,
        private readonly GeradorDocumento $gerador,
    ) {
    }

    /**
     * Devolve o PDF vigente do registro, emitindo-o se ainda não houver um
     * arquivo válido.
     *
     * Não autoriza nada: quem chama precisa ter verificado a Policy do
     * registro antes.
     */
    public function emitir(string $tipo, Model $registro, ?User $usuario = null): DocumentoEmitido
    {
        $documento = $this->catalogo->montar($tipo, $registro);
        $hash = HashConteudo::calcular($documento->dados, (int) config('documentos.versao_layout'));

        $vigente = DocumentoGerado::query()
            ->doRegistro($tipo, (int) $registro->getKey())
            ->vigentes()
            ->first();

        if ($vigente !== null && $vigente->hashConteudo === $hash && $this->disco()->exists($vigente->caminho)) {
            return new DocumentoEmitido($vigente, $this->nomeDownload($documento), true);
        }

        return new DocumentoEmitido(
            $this->gravar($tipo, $registro, $documento, $hash, $usuario),
            $this->nomeDownload($documento),
            false,
        );
    }

    /**
     * Caminho absoluto do arquivo, para quem precisa lê-lo fora do streaming
     * HTTP — a montagem do dossiê em ZIP, por exemplo.
     */
    public function caminhoAbsoluto(DocumentoGerado $arquivo): string
    {
        return $this->disco()->path($arquivo->caminho);
    }

    /** Disco do acervo de PDFs emitidos (config/filesystems.php). */
    public function nomeDisco(): string
    {
        return (string) config('documentos.disco');
    }

    private function disco(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk($this->nomeDisco());
    }

    /**
     * Gera o PDF, grava em disco e substitui a versão vigente.
     *
     * A gravação do arquivo acontece ANTES da transação: o caminho contém o
     * hash do conteúdo, então duas emissões concorrentes escrevem bytes
     * idênticos no mesmo lugar e nenhuma corrompe a outra. Escrever fora da
     * transação também evita manter a linha travada durante a renderização.
     */
    private function gravar(
        string $tipo,
        Model $registro,
        DocumentoParaEmissao $documento,
        string $hash,
        ?User $usuario,
    ): DocumentoGerado {
        $acolhidoId = $this->catalogo->acolhidoId($registro);
        $caminho = $this->caminho($tipo, (int) $registro->getKey(), $acolhidoId, $hash);

        $bytes = $this->gerador->gerar($documento->view, $documento->dados, $documento->opcoes);
        $this->disco()->put($caminho, $bytes);

        $atributos = [
            'tipo' => $tipo,
            'registro_id' => (int) $registro->getKey(),
            'acolhido_id' => $acolhidoId,
            'protocolo' => $documento->opcoes['referencia'],
            'hashConteudo' => $hash,
            'caminho' => $caminho,
            'bytes' => strlen($bytes),
            'vigente' => true,
            'geradoEm' => now(),
            'gerado_por' => $usuario?->id,
        ];

        try {
            return DB::transaction(function () use ($tipo, $registro, $atributos): DocumentoGerado {
                // Aposenta a versão anterior antes de inserir a nova: o índice
                // parcial admite uma única linha vigente por registro.
                DocumentoGerado::query()
                    ->doRegistro($tipo, (int) $registro->getKey())
                    ->vigentes()
                    ->update(['vigente' => false]);

                return DocumentoGerado::query()->create($atributos);
            });
        } catch (UniqueConstraintViolationException) {
            // Outra requisição emitiu o mesmo documento no intervalo. Como o
            // caminho é derivado do hash, o arquivo dela é byte a byte igual
            // ao nosso; basta adotar a linha que venceu a corrida.
            return DocumentoGerado::query()
                ->doRegistro($tipo, (int) $registro->getKey())
                ->vigentes()
                ->firstOrFail();
        }
    }

    /**
     * Caminho de armazenamento, deliberadamente sem dado pessoal.
     *
     * Nome de criança acolhida em nome de arquivo vazaria em backup, listagem
     * de diretório ou log de erro; o nome legível existe só no cabeçalho do
     * download. O hash no final torna o arquivo endereçado por conteúdo, o que
     * impede que uma reemissão sobrescreva um arquivo em transmissão.
     */
    private function caminho(string $tipo, int $registroId, ?int $acolhidoId, string $hash): string
    {
        return sprintf(
            '%s/%s/%d-%s.pdf',
            $acolhidoId ?? 'sem-acolhido',
            $tipo,
            $registroId,
            substr($hash, 0, 12),
        );
    }

    /**
     * Nome que o usuário vê ao baixar: legível e carregando o protocolo, para
     * que a via impressa possa ser reconciliada com o registro no sistema.
     *
     * O protocolo mantém a caixa alta e tem a barra trocada por hífen, que é
     * proibida em nome de arquivo no Windows e no Linux.
     */
    private function nomeDownload(DocumentoParaEmissao $documento): string
    {
        $protocolo = str_replace('/', '-', (string) $documento->opcoes['referencia']);

        return Str::slug($documento->nomeArquivo) . '-' . $protocolo . '.pdf';
    }
}
