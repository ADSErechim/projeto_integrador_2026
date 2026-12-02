<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Process;

/**
 * Chamadas ao pg_dump e ao pg_restore.
 *
 * Isolado da rotina de backup para que os testes, que rodam em SQLite, possam
 * substituí-lo; e para concentrar num lugar só o que depende da instalação do
 * PostgreSQL no servidor (pasta das ferramentas, credenciais, tempo limite).
 *
 * A senha do banco vai por PGPASSWORD, e não na linha de comando, onde
 * ficaria visível na lista de processos do servidor.
 */
class FerramentasPostgres
{
    /**
     * Exporta o banco configurado em formato custom (-Fc): compactado e
     * restaurável seletivamente pelo pg_restore.
     *
     * --no-owner e --no-privileges deixam o dump independente do usuário do
     * banco de origem: restaurar num servidor novo não exige recriar o mesmo
     * usuário.
     */
    public function exportar(string $destino): void
    {
        $banco = $this->conexao();

        $this->executar([
            $this->ferramenta('pg_dump'),
            '--format=custom', '--no-owner', '--no-privileges',
            '--host='.$banco['host'], '--port='.$banco['port'],
            '--username='.$banco['username'], '--dbname='.$banco['database'],
            '--file='.$destino,
        ], 'exportar o banco');
    }

    /** Lê o índice do dump: falha se o arquivo estiver corrompido. */
    public function conferir(string $dump): int
    {
        $saida = $this->executar([$this->ferramenta('pg_restore'), '--list', $dump], 'ler o dump do banco');

        // Cada objeto do dump é uma linha sem ";" no início.
        return count(array_filter(explode("\n", $saida), static fn (string $l): bool => trim($l) !== '' && ! str_starts_with(trim($l), ';')));
    }

    /** Restaura o dump num banco que já existe e está vazio. */
    public function restaurar(string $dump, string $bancoDestino): void
    {
        $banco = $this->conexao();

        $this->executar([
            $this->ferramenta('pg_restore'),
            '--no-owner', '--no-privileges', '--exit-on-error',
            '--host='.$banco['host'], '--port='.$banco['port'],
            '--username='.$banco['username'], '--dbname='.$bancoDestino,
            $dump,
        ], 'restaurar o banco');
    }

    /** @return array{host: string, port: string, username: string, password: string, database: string} */
    public function conexao(): array
    {
        $nome = config('database.default');
        $conexao = config("database.connections.{$nome}");

        if (($conexao['driver'] ?? null) !== 'pgsql') {
            throw new FalhaBackup('O backup só funciona com o banco PostgreSQL, usado em produção.');
        }

        return [
            'host' => (string) ($conexao['host'] ?? '127.0.0.1'),
            'port' => (string) ($conexao['port'] ?? '5432'),
            'username' => (string) ($conexao['username'] ?? ''),
            'password' => (string) ($conexao['password'] ?? ''),
            'database' => (string) ($conexao['database'] ?? ''),
        ];
    }

    private function ferramenta(string $nome): string
    {
        $pasta = config('backup.bin_postgres');

        return $pasta ? rtrim($pasta, '/\\').DIRECTORY_SEPARATOR.$nome : $nome;
    }

    /** @param  array<int, string>  $comando */
    private function executar(array $comando, string $acao): string
    {
        // O ambiente real do sistema vai junto, e não só a senha. Dentro de uma
        // requisição web, o componente de processos monta o ambiente do filho
        // a partir de $_ENV e $_SERVER, que no servidor web não trazem as
        // variáveis do sistema operacional (em Apache/PHP-FPM, o $_ENV costuma
        // vir vazio). Sem SYSTEMROOT, o Windows não inicializa a rede no
        // processo filho e o pg_dump falha ao conectar, com a mensagem vazia
        // "pg_dump: error:" — só pela tela; pelo terminal o ambiente vem completo.
        $ambiente = array_merge(getenv() ?: [], ['PGPASSWORD' => $this->conexao()['password']]);

        $resultado = Process::timeout((int) config('backup.tempo_limite', 3600))
            ->env($ambiente)
            ->run($comando);

        if ($resultado->failed()) {
            $detalhe = trim($this->utf8($resultado->errorOutput())) ?: trim($this->utf8($resultado->output())) ?: 'sem mensagem';

            throw new FalhaBackup("Não foi possível {$acao}: {$detalhe}");
        }

        return $resultado->output();
    }

    /**
     * No Windows em português, as ferramentas do PostgreSQL escrevem as
     * mensagens em Windows-1252 ("conexão" com bytes que não são UTF-8). Sem
     * conversão, o texto é cortado no primeiro acento e o erro chega à tela
     * como "pg_dump: error:", sem a causa.
     */
    private function utf8(string $texto): string
    {
        return mb_check_encoding($texto, 'UTF-8') ? $texto : mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }
}
