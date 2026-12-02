<?php

namespace App\Services;

use App\Models\Acolhido;
use App\Models\DocumentoDigitalizado;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Monta o dossiê de um acolhido: vários documentos num único ZIP.
 *
 * Existe para o fluxo de egresso, em que a instituição precisa entregar ou
 * arquivar o conjunto completo de uma só vez. O ZIP — e não um PDF único
 * concatenado — preserva o protocolo individual de cada documento, que é o
 * que permite reconciliar uma via avulsa com o sistema depois.
 *
 * Reaproveita integralmente o acervo do EmissorDocumento: documentos já
 * emitidos e não alterados entram no pacote sem nenhuma renderização.
 */
class DossieAcolhido
{
    /**
     * Prefixo que identifica, nas referências do formulário, um documento
     * digitalizado em vez de um registro do sistema.
     */
    private const PREFIXO_DIGITALIZADO = 'digitalizado';

    public function __construct(
        private readonly CatalogoDocumentos $catalogo,
        private readonly EmissorDocumento $emissor,
        private readonly AcervoDigitalizado $acervo,
    ) {
    }

    /**
     * Grava o ZIP num caminho temporário e devolve-o.
     *
     * @param  Collection<int, array{tipo: string, registro: Model}>  $selecionados
     * @return array{caminho: string, nome: string, incluidos: int, bytes: int}
     */
    public function montar(Acolhido $acolhido, Collection $selecionados, ?User $usuario = null): array
    {
        if ($selecionados->isEmpty()) {
            throw new RuntimeException('Nenhum documento selecionado para o dossiê.');
        }

        // O ZIP é descartável: existe só durante o download e é removido pelo
        // controller depois do envio. Guardá-lo no acervo duplicaria em disco
        // documentos que já estão lá individualmente.
        $caminho = tempnam(sys_get_temp_dir(), 'dossie_') . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Não foi possível criar o arquivo do dossiê em {$caminho}.");
        }

        $incluidos = 0;

        foreach ($selecionados as $item) {
            // Autorização por documento, e não pelo dossiê: a seleção pode
            // misturar tipos com regras diferentes, e um acompanhamento
            // psicológico não pode entrar no pacote de quem não o lê só por
            // estar acompanhado de documentos que essa pessoa lê.
            if (Gate::denies('view', $item['registro'])) {
                continue;
            }

            // Escaneado entra como está; só o registro do sistema passa pela
            // emissão. O egresso leva a certidão em papel junto dos relatórios,
            // e para ele os dois são o mesmo pacote.
            if ($item['registro'] instanceof DocumentoDigitalizado) {
                if (! $this->acervo->existe($item['registro'])) {
                    continue;
                }

                $zip->addFile(
                    $this->acervo->caminhoAbsoluto($item['registro']),
                    'digitalizados/' . $item['registro']->nomeDownload(),
                );
                $incluidos++;

                continue;
            }

            $emitido = $this->emissor->emitir($item['tipo'], $item['registro'], $usuario);
            $zip->addFile($this->emissor->caminhoAbsoluto($emitido->arquivo), $emitido->nomeDownload);
            $incluidos++;
        }

        $zip->close();

        if ($incluidos === 0) {
            @unlink($caminho);

            throw new RuntimeException('Nenhum dos documentos selecionados pôde ser exportado.');
        }

        return [
            'caminho' => $caminho,
            'nome' => $this->nomeDossie($acolhido),
            'incluidos' => $incluidos,
            'bytes' => filesize($caminho),
        ];
    }

    /**
     * Resolve os pares tipo/registro enviados pelo formulário em modelos
     * carregados, descartando o que não pertence ao acolhido da consulta.
     *
     * A checagem de pertencimento é o que impede que um identificador trocado
     * na requisição traga para o dossiê o documento de outra criança.
     *
     * @param  array<int, string>  $referencias  Pares no formato "tipo:id".
     * @return Collection<int, array{tipo: string, registro: Model}>
     */
    public function resolver(Acolhido $acolhido, array $referencias): Collection
    {
        return collect($referencias)
            ->map(function (string $referencia) use ($acolhido): ?array {
                [$tipo, $id] = array_pad(explode(':', $referencia, 2), 2, null);

                if (! is_numeric($id)) {
                    return null;
                }

                if ($tipo === self::PREFIXO_DIGITALIZADO) {
                    return $this->resolverDigitalizado($acolhido, (int) $id);
                }

                if (! in_array($tipo, $this->catalogo->tipos(), true)) {
                    return null;
                }

                $registro = $this->catalogo->registros($tipo, (int) $id)->first();

                if ($registro === null || $this->catalogo->acolhidoId($registro) !== $acolhido->id) {
                    return null;
                }

                return ['tipo' => $tipo, 'registro' => $registro];
            })
            ->filter()
            ->values();
    }

    /**
     * Mesma checagem de pertencimento aplicada aos registros do sistema: um
     * identificador trocado na requisição não pode trazer para o dossiê o
     * escaneado de outra criança.
     *
     * @return array{tipo: string, registro: Model}|null
     */
    private function resolverDigitalizado(Acolhido $acolhido, int $id): ?array
    {
        $documento = DocumentoDigitalizado::query()->find($id);

        if ($documento === null || $documento->acolhido_id !== $acolhido->id) {
            return null;
        }

        return ['tipo' => self::PREFIXO_DIGITALIZADO, 'registro' => $documento];
    }

    private function nomeDossie(Acolhido $acolhido): string
    {
        return sprintf('dossie-%s-%s.zip', Str::slug((string) $acolhido->nome), now()->format('Y-m-d'));
    }
}
