<?php

namespace App\Services\Backup;

use App\Models\Backup;
use App\Models\User;
use App\Services\AuditRecorder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;
use ZipArchive;

/**
 * Gera, verifica e restaura os backups do sistema.
 *
 * Um backup é um ZIP com criptografia AES-256 em todas as entradas:
 *
 *   manifesto.json                 data, versão do esquema, contagens e o
 *                                  SHA-256 de cada item, para a verificação
 *   banco/domus.dump               pg_dump em formato custom
 *   arquivos/<disco>/<caminho>     cada arquivo dos discos de config/backup.php
 *
 * O ZIP abre no 7-Zip com a senha, o que permite inspecionar uma cópia sem o
 * sistema. Os caminhos dos arquivos são os dos discos, que por desenho não
 * carregam nome de criança (ver AcervoDigitalizado e EmissorDocumento).
 *
 * O arquivo é escrito com extensão ".parcial" e só recebe o nome final depois
 * de fechado: um backup interrompido no meio nunca é confundido com um bom.
 */
class RotinaBackup
{
    private const FORMATO = 1;

    private const TRAVA = 'domus-backup';

    public function __construct(
        private readonly FerramentasPostgres $postgres,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /**
     * Gera um backup completo e aplica a retenção.
     *
     * @throws FalhaBackup
     */
    public function gerar(string $origem, ?User $usuario = null): Backup
    {
        $senha = $this->senha();

        // Uma execução por vez: o agendamento noturno e um "Gerar agora"
        // simultâneos disputariam o mesmo dump e a mesma pasta.
        $trava = Cache::lock(self::TRAVA, (int) config('backup.tempo_limite', 3600) + 300);
        if (! $trava->get()) {
            throw new FalhaBackup('Já existe um backup em andamento. Aguarde a conclusão e tente de novo.');
        }

        // Tudo o que vem depois de pegar a trava fica dentro deste try. Uma
        // falha logo no início (pasta inacessível, banco fora do ar ao criar
        // o registro) deixaria a trava presa, e todo backup seria recusado
        // como "em andamento" até ela expirar, mais de uma hora depois.
        try {
            return $this->executar($origem, $usuario, $senha);
        } finally {
            $trava->release();
        }
    }

    /** O backup em si, já com a trava em mãos. */
    private function executar(string $origem, ?User $usuario, string $senha): Backup
    {
        $pasta = $this->pasta();
        $this->limparInterrompidos($pasta);

        $backup = Backup::query()->create([
            'arquivo' => '',
            'origem' => $origem,
            'status' => Backup::STATUS_EM_ANDAMENTO,
            'iniciadoEm' => now(),
            'usuario_id' => $usuario?->getKey(),
        ]);
        // Nome no horário de Brasília, que é o que a equipe vê ao copiar para
        // o HD. O número do registro no fim garante nome único mesmo com dois
        // backups no mesmo segundo (um manual coincidindo com o noturno).
        $backup->update(['arquivo' => 'domus-backup-'.now(config('backup.fuso'))->format('Y-m-d-His').'-'.$backup->id.'.zip']);
        $temporaria = $pasta.DIRECTORY_SEPARATOR.'.tmp-'.$backup->id;
        $parcial = $backup->caminho().'.parcial';

        try {
            File::ensureDirectoryExists($temporaria);
            $dump = $temporaria.DIRECTORY_SEPARATOR.'domus.dump';
            $this->postgres->exportar($dump);

            $resumo = $this->montarZip($parcial, $dump, $senha);

            if (! rename($parcial, $backup->caminho())) {
                throw new FalhaBackup('Não foi possível dar o nome final ao arquivo de backup.');
            }

            $backup->update([
                'status' => Backup::STATUS_CONCLUIDO,
                'concluidoEm' => now(),
                'bytes' => filesize($backup->caminho()),
                'hashArquivo' => hash_file('sha256', $backup->caminho()),
                'resumo' => $resumo,
            ]);

            $this->auditoria->recordExternalChange(
                subjectType: Backup::class,
                subjectId: $backup->id,
                event: 'backup_gerado',
                newValues: ['nomeBackup' => $backup->arquivo, 'origem' => $origem, 'bytes' => $backup->bytes],
                userId: $usuario?->getKey(),
                category: 'backup',
            );

            $this->aplicarRetencao();

            return $backup->refresh();
        } catch (Throwable $erro) {
            @unlink($parcial);
            $backup->update([
                'status' => Backup::STATUS_FALHOU,
                'concluidoEm' => now(),
                'erro' => mb_substr($erro->getMessage(), 0, 2000),
            ]);

            throw $erro instanceof FalhaBackup ? $erro : new FalhaBackup('O backup falhou: '.$erro->getMessage(), 0, $erro);
        } finally {
            File::deleteDirectory($temporaria);
        }
    }

    /**
     * Confere um backup e registra o resultado na auditoria.
     *
     * O registro vale também para a verificação que reprova ou que nem chega
     * a abrir o arquivo (senha errada, arquivo corrompido): um backup que
     * falhou na conferência precisa deixar rastro, e não só o que passou.
     *
     * @param  string  $contexto  "verificacao" (tela ou terminal) ou "restauracao".
     * @return array{ok: bool, problemas: array<int, string>, itens: int, objetosBanco: int}
     */
    public function verificar(string $caminho, ?Backup $registro = null, ?User $usuario = null, string $contexto = 'verificacao'): array
    {
        try {
            $resultado = $this->conferir($caminho, $registro);
        } catch (FalhaBackup $erro) {
            $this->auditarVerificacao($caminho, $registro, $usuario, $contexto, false, [$erro->getMessage()], 0);

            throw $erro;
        }

        $this->auditarVerificacao($caminho, $registro, $usuario, $contexto, $resultado['ok'], $resultado['problemas'], $resultado['itens']);

        return $resultado;
    }

    /** @param  array<int, string>  $problemas */
    private function auditarVerificacao(string $caminho, ?Backup $registro, ?User $usuario, string $contexto, bool $ok, array $problemas, int $itens): void
    {
        $this->auditoria->recordExternalChange(
            subjectType: Backup::class,
            subjectId: $registro?->id,
            event: 'backup_verificado',
            newValues: [
                'nomeBackup' => basename($caminho),
                'contexto' => $contexto,
                'integro' => $ok,
                'itens' => $itens,
                // Os primeiros problemas bastam para a trilha; a lista inteira
                // de um arquivo muito corrompido não acrescenta.
                'problemas' => array_slice($problemas, 0, 5),
            ],
            userId: $usuario?->getKey(),
            category: 'backup',
        );
    }

    /**
     * Confere um backup: senha, manifesto, o SHA-256 de cada item e a
     * leitura do dump pelo pg_restore. Não altera nada nos dados do sistema.
     *
     * @return array{ok: bool, problemas: array<int, string>, itens: int, objetosBanco: int}
     */
    private function conferir(string $caminho, ?Backup $registro = null): array
    {
        $problemas = [];
        $objetos = 0;
        $zip = $this->abrir($caminho);
        $manifesto = $this->manifesto($zip);

        $itens = array_merge([$manifesto['banco']], $manifesto['arquivos']);

        // Caminhos fora do padrão são recusados aqui, antes de qualquer
        // escrita: um manifesto adulterado com "../" faria a restauração
        // criar o banco e só então recusar o arquivo perigoso.
        foreach ($itens as $indice => $item) {
            $esperado = $indice === 0 ? '#^banco/domus\.dump$#' : '#^arquivos/[A-Za-z0-9_-]+/[^\\\\:]+$#';
            if (! is_string($item['caminho'] ?? null) || ! preg_match($esperado, $item['caminho']) || str_contains($item['caminho'], '..')) {
                $zip->close();

                return ['ok' => false, 'problemas' => ['Caminho inválido no manifesto: '.($item['caminho'] ?? '?')], 'itens' => count($itens), 'objetosBanco' => 0];
            }
        }

        foreach ($itens as $item) {
            $hash = $this->hashEntrada($zip, $item['caminho']);
            if ($hash === null) {
                $problemas[] = "Item ausente ou ilegível: {$item['caminho']}";
            } elseif ($hash !== $item['sha256']) {
                $problemas[] = "Item alterado ou corrompido: {$item['caminho']}";
            }
        }

        // O hash confere os bytes; o pg_restore confere que eles formam um
        // dump que o PostgreSQL consegue ler.
        if ($problemas === []) {
            $temporaria = $this->pasta().DIRECTORY_SEPARATOR.'.verificacao-'.bin2hex(random_bytes(4));
            try {
                File::ensureDirectoryExists($temporaria);
                $dump = $this->extrair($zip, $manifesto['banco']['caminho'], $temporaria.DIRECTORY_SEPARATOR.'domus.dump');
                $objetos = $this->postgres->conferir($dump);
            } catch (FalhaBackup $erro) {
                $problemas[] = $erro->getMessage();
            } finally {
                File::deleteDirectory($temporaria);
            }
        }
        $zip->close();

        $ok = $problemas === [];
        if ($ok && $registro !== null) {
            $registro->update(['verificadoEm' => now()]);
        }

        return ['ok' => $ok, 'problemas' => $problemas, 'itens' => count($itens), 'objetosBanco' => $objetos];
    }

    /**
     * Restaura um backup sem nunca sobrescrever dados existentes.
     *
     * O banco de destino precisa não existir ou estar vazio; a pasta de
     * arquivos precisa estar vazia. É o caso de um servidor novo, depois de
     * uma perda, ou de um teste de restauração num banco à parte.
     *
     * @return array{banco: string, arquivos: array<string, int>, pasta: string}
     */
    public function restaurar(string $caminho, string $bancoDestino, string $pastaArquivos): array
    {
        if (! preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $bancoDestino)) {
            throw new FalhaBackup('Nome de banco inválido. Use só letras minúsculas, números e "_", começando por letra.');
        }

        $verificacao = $this->verificar($caminho, contexto: 'restauracao');
        if (! $verificacao['ok']) {
            throw new FalhaBackup("O backup não passou na verificação e não será restaurado:\n- ".implode("\n- ", $verificacao['problemas']));
        }

        if (File::isDirectory($pastaArquivos) && File::allFiles($pastaArquivos) !== []) {
            throw new FalhaBackup("A pasta {$pastaArquivos} não está vazia. A restauração não sobrescreve arquivos.");
        }

        $this->prepararBanco($bancoDestino);

        $zip = $this->abrir($caminho);
        $manifesto = $this->manifesto($zip);
        $temporaria = $this->pasta().DIRECTORY_SEPARATOR.'.restauracao-'.bin2hex(random_bytes(4));

        try {
            File::ensureDirectoryExists($temporaria);
            $dump = $this->extrair($zip, $manifesto['banco']['caminho'], $temporaria.DIRECTORY_SEPARATOR.'domus.dump');
            $this->postgres->restaurar($dump, $bancoDestino);

            $porDisco = [];
            foreach ($manifesto['arquivos'] as $item) {
                [, $disco, $relativo] = explode('/', $item['caminho'], 3);
                $this->extrair($zip, $item['caminho'], $pastaArquivos.DIRECTORY_SEPARATOR.$disco.DIRECTORY_SEPARATOR.$relativo);
                $porDisco[$disco] = ($porDisco[$disco] ?? 0) + 1;
            }
        } finally {
            $zip->close();
            File::deleteDirectory($temporaria);
        }

        $this->auditoria->recordExternalChange(
            subjectType: Backup::class,
            subjectId: null,
            event: 'backup_restaurado',
            newValues: ['nomeBackup' => basename($caminho), 'banco' => $bancoDestino, 'pasta' => $pastaArquivos],
            category: 'backup',
        );

        return ['banco' => $bancoDestino, 'arquivos' => $porDisco, 'pasta' => $pastaArquivos];
    }

    /** Sem BACKUP_SENHA nenhum backup é gerado: nunca existe cópia aberta dos dados. */
    public function senhaConfigurada(): bool
    {
        return filled(config('backup.senha'));
    }

    // --- Geração -----------------------------------------------------------

    /**
     * Restos de uma execução que morreu no meio (queda de energia, servidor
     * desligado): o registro preso em "em andamento", o ZIP ".parcial" e a
     * pasta temporária — que guarda o dump do banco SEM senha e não pode
     * ficar esquecida no servidor.
     *
     * Só é chamado com a trava em mãos: se nenhuma outra execução está
     * rodando, todo "em andamento" que sobrou é de uma que foi interrompida.
     */
    private function limparInterrompidos(string $pasta): void
    {
        Backup::query()
            ->where('status', Backup::STATUS_EM_ANDAMENTO)
            ->update([
                'status' => Backup::STATUS_FALHOU,
                'concluidoEm' => now(),
                'erro' => 'Interrompido antes de concluir (o servidor ou o processo foi encerrado durante o backup).',
            ]);

        // As pastas de geração (.tmp-) são protegidas pela trava, então
        // qualquer uma que sobrou é resto. As de verificação e restauração
        // não usam a trava e podem estar em uso agora: só saem depois do
        // tempo limite.
        $limite = time() - (int) config('backup.tempo_limite', 3600);
        // glob, e não File::directories(): este ignora pastas que começam
        // com ponto, e as temporárias se chamam ".tmp-N". Sem isso, o dump
        // sem senha ficaria esquecido no servidor.
        foreach (glob($pasta.DIRECTORY_SEPARATOR.'.*', GLOB_ONLYDIR) ?: [] as $diretorio) {
            $nome = basename($diretorio);
            if (str_starts_with($nome, '.tmp-')
                || (preg_match('/^\.(verificacao|restauracao)-/', $nome) && filemtime($diretorio) < $limite)) {
                File::deleteDirectory($diretorio);
            }
        }
        foreach (File::glob($pasta.DIRECTORY_SEPARATOR.'*.parcial') as $resto) {
            @unlink($resto);
        }
    }

    /** @return array<string, mixed> resumo gravado em Backup.resumo */
    private function montarZip(string $destino, string $dump, string $senha): array
    {
        $zip = new ZipArchive();
        if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new FalhaBackup("Não foi possível criar o arquivo {$destino}.");
        }

        $manifesto = [
            'formato' => self::FORMATO,
            'sistema' => 'Domus',
            'geradoEm' => now()->toIso8601String(),
            // Indica com que versão do esquema o banco foi exportado.
            'ultimaMigration' => $this->ultimaMigration(),
            'banco' => $this->adicionar($zip, $dump, 'banco/domus.dump', $senha),
            'discos' => [],
            'arquivos' => [],
        ];

        foreach (config('backup.discos', []) as $disco) {
            $armazenamento = Storage::disk($disco);
            $quantidade = 0;
            $bytes = 0;
            foreach ($armazenamento->allFiles() as $relativo) {
                // Arquivos de controle do Laravel (.gitignore) não são dados.
                if (basename($relativo) === '.gitignore') {
                    continue;
                }
                $item = $this->adicionar($zip, $armazenamento->path($relativo), "arquivos/{$disco}/".str_replace('\\', '/', $relativo), $senha);
                $manifesto['arquivos'][] = $item;
                $quantidade++;
                $bytes += $item['bytes'];
            }
            $manifesto['discos'][$disco] = ['arquivos' => $quantidade, 'bytes' => $bytes];
        }

        $zip->addFromString('manifesto.json', json_encode($manifesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->setEncryptionName('manifesto.json', ZipArchive::EM_AES_256, $senha);

        if (! $zip->close()) {
            throw new FalhaBackup('Não foi possível concluir a gravação do arquivo de backup: '.$zip->getStatusString());
        }

        return [
            'bancoBytes' => $manifesto['banco']['bytes'],
            'discos' => $manifesto['discos'],
            'ultimaMigration' => $manifesto['ultimaMigration'],
        ];
    }

    /** @return array{caminho: string, bytes: int, sha256: string} */
    private function adicionar(ZipArchive $zip, string $origem, string $nome, string $senha): array
    {
        if (! $zip->addFile($origem, $nome)) {
            throw new FalhaBackup("Não foi possível incluir {$nome} no backup.");
        }
        $zip->setEncryptionName($nome, ZipArchive::EM_AES_256, $senha);
        // PDFs, imagens e o dump já vêm compactados: armazenar sem nova
        // compressão economiza tempo sem custar espaço.
        $zip->setCompressionName($nome, ZipArchive::CM_STORE);

        return ['caminho' => $nome, 'bytes' => (int) filesize($origem), 'sha256' => hash_file('sha256', $origem)];
    }

    /**
     * Apaga da pasta do servidor os backups além da retenção. Os registros
     * ficam no histórico; só o arquivo sai. Restos de execuções interrompidas
     * (.parcial) também são removidos.
     */
    private function aplicarRetencao(): void
    {
        $manter = max(1, (int) config('backup.retencao', 14));

        Backup::query()
            ->where('status', Backup::STATUS_CONCLUIDO)
            ->orderByDesc('iniciadoEm')
            ->get()
            ->slice($manter)
            ->each(static fn (Backup $antigo) => @unlink($antigo->caminho()));

        foreach (File::glob($this->pasta().DIRECTORY_SEPARATOR.'*.parcial') as $resto) {
            @unlink($resto);
        }
    }

    // --- Leitura -------------------------------------------------------------

    private function abrir(string $caminho): ZipArchive
    {
        if (! is_file($caminho)) {
            throw new FalhaBackup("Arquivo de backup não encontrado: {$caminho}");
        }

        $zip = new ZipArchive();
        if ($zip->open($caminho, ZipArchive::RDONLY) !== true) {
            throw new FalhaBackup('O arquivo não é um ZIP válido ou está corrompido.');
        }
        $zip->setPassword($this->senha());

        return $zip;
    }

    /** @return array<string, mixed> */
    private function manifesto(ZipArchive $zip): array
    {
        $conteudo = $zip->getFromName('manifesto.json');
        if ($conteudo === false) {
            $zip->close();

            throw new FalhaBackup('Não foi possível ler o manifesto. A senha configurada não é a deste backup, ou o arquivo não foi gerado pelo Domus.');
        }

        $manifesto = json_decode($conteudo, true);
        if (! is_array($manifesto) || ($manifesto['formato'] ?? null) !== self::FORMATO) {
            $zip->close();

            throw new FalhaBackup('Manifesto em formato desconhecido.');
        }

        return $manifesto;
    }

    private function hashEntrada(ZipArchive $zip, string $nome): ?string
    {
        $fluxo = $zip->getStream($nome);
        if ($fluxo === false) {
            return null;
        }

        $contexto = hash_init('sha256');
        while (! feof($fluxo)) {
            $bloco = fread($fluxo, 1 << 20);
            if ($bloco === false) {
                fclose($fluxo);

                return null;
            }
            hash_update($contexto, $bloco);
        }
        fclose($fluxo);

        return hash_final($contexto);
    }

    /**
     * Copia uma entrada do ZIP para o disco, sem carregá-la inteira na
     * memória. Recusa caminhos com ".." — um ZIP adulterado não pode
     * escrever fora da pasta de destino.
     */
    private function extrair(ZipArchive $zip, string $nome, string $destino): string
    {
        if (str_contains($nome, '..') || str_contains($destino, '..')) {
            throw new FalhaBackup("Caminho inválido no backup: {$nome}");
        }

        $fluxo = $zip->getStream($nome);
        if ($fluxo === false) {
            throw new FalhaBackup("Não foi possível ler {$nome} do backup.");
        }

        File::ensureDirectoryExists(dirname($destino));
        $saida = fopen($destino, 'wb');
        stream_copy_to_stream($fluxo, $saida);
        fclose($saida);
        fclose($fluxo);

        return $destino;
    }

    // --- Restauração -------------------------------------------------------

    private function prepararBanco(string $nome): void
    {
        $existe = DB::selectOne('SELECT 1 AS existe FROM pg_database WHERE datname = ?', [$nome]) !== null;

        if (! $existe) {
            DB::statement('CREATE DATABASE "'.$nome.'"');

            return;
        }

        config(['database.connections.backup_destino' => array_merge(
            config('database.connections.'.config('database.default')),
            ['database' => $nome],
        )]);
        DB::purge('backup_destino');
        $tabelas = DB::connection('backup_destino')
            ->selectOne("SELECT count(*) AS n FROM information_schema.tables WHERE table_schema = 'public'")->n;
        DB::disconnect('backup_destino');

        if ((int) $tabelas > 0) {
            throw new FalhaBackup("O banco \"{$nome}\" já tem tabelas. A restauração só grava em banco vazio; informe outro nome ou um banco novo.");
        }
    }

    // --- Apoio -------------------------------------------------------------

    /** Informativa no manifesto: a falta dela não pode impedir o backup. */
    private function ultimaMigration(): ?string
    {
        try {
            return DB::table('migrations')->orderByDesc('id')->value('migration');
        } catch (Throwable) {
            return null;
        }
    }

    private function senha(): string
    {
        $senha = (string) config('backup.senha');
        if ($senha === '') {
            throw new FalhaBackup('A senha de backup não está configurada (BACKUP_SENHA no .env). Sem ela, nenhum backup é gerado, verificado ou restaurado; a geração é bloqueada para que nunca exista uma cópia aberta dos dados.');
        }

        return $senha;
    }

    private function pasta(): string
    {
        $pasta = rtrim((string) config('backup.diretorio'), '/\\');

        // Sem isto, uma pasta inacessível viraria erro técnico no terminal e
        // erro 500 na tela.
        try {
            File::ensureDirectoryExists($pasta);
        } catch (Throwable) {
        }
        if (! is_dir($pasta) || ! is_writable($pasta)) {
            throw new FalhaBackup("A pasta de backups ({$pasta}) não existe ou não permite gravação. Se ela fica num disco externo, confira se ele está conectado; senão, peça à TI para revisar BACKUP_DIRETORIO.");
        }

        return $pasta;
    }
}
