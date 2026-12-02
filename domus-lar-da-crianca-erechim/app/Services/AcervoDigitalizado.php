<?php

namespace App\Services;

use App\Models\DocumentoDigitalizado;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda e recupera os documentos digitalizados.
 *
 * O arquivo é endereçado pelo SHA-256 do próprio conteúdo. Isso dá duas
 * coisas de graça: o mesmo documento enviado duas vezes ocupa espaço uma vez
 * só — frequente na digitalização em massa, em que o operador perde a conta
 * do que já passou pelo scanner — e o caminho em disco não carrega nome de
 * criança, que vazaria em backup, listagem de diretório ou log de erro.
 *
 * Nenhum método aqui autoriza nada: quem chama verifica a Policy antes.
 */
class AcervoDigitalizado
{
    /**
     * Grava o upload e registra a linha correspondente.
     *
     * @param  array{acolhido_id: int, tipo: string, registro_id?: int|null, descricao?: string|null, dataDocumento?: string|null}  $atributos
     */
    public function armazenar(UploadedFile $arquivo, array $atributos, ?User $usuario = null): DocumentoDigitalizado
    {
        $hash = hash_file('sha256', $arquivo->getRealPath());
        $caminho = $this->caminho($hash, $arquivo->getClientOriginalExtension());

        // Só escreve se o blob ainda não existir. Reenvio do mesmo arquivo
        // cria linha nova — o vínculo e a descrição podem ser outros — mas
        // não duplica bytes em disco.
        if (! $this->disco()->exists($caminho)) {
            $this->disco()->put($caminho, file_get_contents($arquivo->getRealPath()));
        }

        return DocumentoDigitalizado::query()->create([
            'acolhido_id' => $atributos['acolhido_id'],
            'tipo' => $atributos['tipo'],
            'registro_id' => $atributos['registro_id'] ?? null,
            'descricao' => $atributos['descricao'] ?? null,
            'dataDocumento' => $atributos['dataDocumento'] ?? null,
            'nomeOriginal' => $arquivo->getClientOriginalName(),
            'caminho' => $caminho,
            'hashArquivo' => $hash,
            'mime' => $arquivo->getMimeType(),
            'bytes' => $arquivo->getSize(),
            'enviadoEm' => now(),
            'enviado_por' => $usuario?->id,
        ]);
    }

    /**
     * Remove a linha e, só então, o blob — e apenas se nenhuma outra linha
     * ainda o referenciar. Sem essa checagem, apagar um reenvio levaria junto
     * o documento original, que compartilha o mesmo arquivo.
     */
    public function remover(DocumentoDigitalizado $documento): void
    {
        $caminho = $documento->caminho;
        $documento->delete();

        $aindaReferenciado = DocumentoDigitalizado::query()
            ->where('caminho', $caminho)
            ->exists();

        if (! $aindaReferenciado) {
            $this->disco()->delete($caminho);
        }
    }

    /** Caminho absoluto, para quem precisa ler o arquivo fora do HTTP (o ZIP do dossiê). */
    public function caminhoAbsoluto(DocumentoDigitalizado $documento): string
    {
        return $this->disco()->path($documento->caminho);
    }

    /** O arquivo do escaneado ainda está no disco. */
    public function existe(DocumentoDigitalizado $documento): bool
    {
        return $this->disco()->exists($documento->caminho);
    }

    /** Disco do acervo digitalizado (config/filesystems.php). */
    public function nomeDisco(): string
    {
        return (string) config('documentos.digitalizacao.disco');
    }

    private function disco(): Filesystem
    {
        return Storage::disk($this->nomeDisco());
    }

    /**
     * Caminho derivado do conteúdo, com os dois primeiros caracteres do hash
     * como subdiretório: um acervo de milhares de arquivos num diretório só
     * degrada listagem e backup em sistemas de arquivos comuns.
     */
    private function caminho(string $hash, string $extensao): string
    {
        $extensao = strtolower($extensao) ?: 'bin';

        return sprintf('%s/%s.%s', substr($hash, 0, 2), $hash, $extensao);
    }
}
