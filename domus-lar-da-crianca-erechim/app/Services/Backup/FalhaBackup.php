<?php

namespace App\Services\Backup;

use RuntimeException;

/**
 * Falha esperada da rotina de backup, com mensagem em português pronta para
 * a tela e para o terminal: senha ausente, backup em andamento, ferramenta do
 * PostgreSQL indisponível, arquivo corrompido, destino não vazio.
 */
class FalhaBackup extends RuntimeException
{
}
