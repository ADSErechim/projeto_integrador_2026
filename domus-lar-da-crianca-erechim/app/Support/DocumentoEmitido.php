<?php

namespace App\Support;

use App\Models\DocumentoGerado;

/**
 * Resultado de uma emissão: o registro do arquivo e como entregá-lo.
 *
 * O nome de download acompanha o resultado em vez de ser gravado no banco.
 * Ele deriva do nome do acolhido, e repeti-lo numa coluna só multiplicaria
 * lugares onde um dado pessoal precisa ser protegido — o caminho em disco é
 * propositalmente opaco pelo mesmo motivo.
 */
final readonly class DocumentoEmitido
{
    public function __construct(
        public DocumentoGerado $arquivo,
        public string $nomeDownload,
        /** Verdadeiro quando o arquivo já existia e foi reaproveitado. */
        public bool $reaproveitado,
    ) {
    }
}
