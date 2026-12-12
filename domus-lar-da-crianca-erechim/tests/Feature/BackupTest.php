<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\User;
use App\Services\Backup\FalhaBackup;
use App\Services\Backup\FerramentasPostgres;
use App\Services\Backup\RotinaBackup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

/**
 * Backup: geração, verificação e situações adversas, mais a tela.
 *
 * A suíte roda em SQLite, então o pg_dump/pg_restore são substituídos por uma
 * versão falsa (o dump vira um arquivo de texto). A restauração completa num
 * PostgreSQL real foi testada à parte — ver docs/BACKUP.md, seção "Testes".
 */
class BackupTest extends TestCase
{
    private const SENHA = 'senha-de-teste';

    private string $pasta;

    private PostgresFalso $postgres;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('Backup', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('arquivo');
            $table->string('origem');
            $table->string('status');
            $table->text('erro')->nullable();
            $table->bigInteger('bytes')->nullable();
            $table->string('hashArquivo', 64)->nullable();
            $table->json('resumo')->nullable();
            $table->dateTime('iniciadoEm');
            $table->dateTime('concluidoEm')->nullable();
            $table->dateTime('verificadoEm')->nullable();
            $table->dateTime('copiadoEm')->nullable();
            $table->string('midiaCopia')->nullable();
            $table->unsignedInteger('usuario_id')->nullable();
            $table->unsignedInteger('copiado_por')->nullable();
        });
        DB::table('Usuario')->insert(['id' => 1, 'nome' => 'Coordenação', 'tipo_usuario' => User::PAPEL_COORDENADOR, 'status' => 'ATIVO']);

        Storage::fake('documentos');
        Storage::fake('digitalizados');
        Storage::disk('documentos')->put('1/visita/1-abc.pdf', 'PDF emitido');
        Storage::disk('digitalizados')->put('4a/4abcdef.pdf', 'certidão escaneada');
        Storage::disk('digitalizados')->put('7a/7abcdef.jpg', 'carteira de vacinação');

        $this->pasta = storage_path('framework/testing/backups-'.bin2hex(random_bytes(4)));
        config(['backup.diretorio' => $this->pasta, 'backup.senha' => self::SENHA, 'backup.retencao' => 14]);

        $this->postgres = new PostgresFalso();
        $this->app->instance(FerramentasPostgres::class, $this->postgres);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);
        parent::tearDown();
    }

    // --- Geração -------------------------------------------------------------

    public function test_gera_zip_cifrado_com_banco_e_os_dois_acervos(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $this->assertSame(Backup::STATUS_CONCLUIDO, $backup->status);
        $this->assertFileExists($backup->caminho());
        $this->assertSame(['arquivos' => 1, 'bytes' => 11], $backup->resumo['discos']['documentos']);
        $this->assertSame(2, $backup->resumo['discos']['digitalizados']['arquivos']);
        $this->assertSame(hash_file('sha256', $backup->caminho()), $backup->hashArquivo);

        // Sem a senha, nenhuma entrada é legível — nem o manifesto.
        $zip = new ZipArchive();
        $zip->open($backup->caminho());
        $this->assertFalse($zip->getFromName('manifesto.json'));
        $this->assertFalse($zip->getFromName('arquivos/digitalizados/4a/4abcdef.pdf'));

        $zip->setPassword(self::SENHA);
        $this->assertSame('certidão escaneada', $zip->getFromName('arquivos/digitalizados/4a/4abcdef.pdf'));
        $this->assertSame('dump falso do banco', $zip->getFromName('banco/domus.dump'));
        $zip->close();
    }

    public function test_sem_senha_nao_gera_nada(): void
    {
        config(['backup.senha' => null]);

        try {
            $this->rotina()->gerar(Backup::ORIGEM_AGENDADO);
            $this->fail('Deveria recusar sem senha.');
        } catch (FalhaBackup $erro) {
            $this->assertStringContainsString('senha de backup não está configurada', $erro->getMessage());
        }

        $this->assertSame(0, Backup::query()->count());
        $this->assertSame([], glob($this->pasta.'/*.zip') ?: []);
    }

    public function test_falha_do_pg_dump_registra_o_erro_sem_deixar_restos_e_libera_a_trava(): void
    {
        $this->postgres->falharExportacao = true;

        try {
            $this->rotina()->gerar(Backup::ORIGEM_AGENDADO);
            $this->fail('Deveria propagar a falha.');
        } catch (FalhaBackup) {
        }

        $registro = Backup::query()->sole();
        $this->assertSame(Backup::STATUS_FALHOU, $registro->status);
        $this->assertStringContainsString('conexão recusada', $registro->erro);
        // Nem ZIP parcial nem a pasta temporária (que teria o dump sem senha).
        $this->assertSame([], array_diff(scandir($this->pasta), ['.', '..']));

        $this->postgres->falharExportacao = false;
        $this->assertTrue($this->rotina()->gerar(Backup::ORIGEM_MANUAL)->concluido());
    }

    public function test_pasta_inacessivel_falha_com_mensagem_e_nao_prende_a_trava(): void
    {
        // Uma falha antes do bloco de limpeza não pode deixar a trava presa:
        // todo backup seguinte seria recusado como "em andamento" por mais de
        // uma hora.
        $arquivoNoLugarDaPasta = $this->pasta.'-arquivo';
        file_put_contents($arquivoNoLugarDaPasta, 'não é uma pasta');
        config(['backup.diretorio' => $arquivoNoLugarDaPasta]);

        try {
            $this->rotina()->gerar(Backup::ORIGEM_AGENDADO);
            $this->fail('Deveria recusar a pasta.');
        } catch (FalhaBackup $erro) {
            $this->assertStringContainsString('não existe ou não permite gravação', $erro->getMessage());
        } finally {
            unlink($arquivoNoLugarDaPasta);
        }

        config(['backup.diretorio' => $this->pasta]);
        $this->assertTrue($this->rotina()->gerar(Backup::ORIGEM_MANUAL)->concluido());
    }

    public function test_execucao_simultanea_e_recusada(): void
    {
        $trava = Cache::lock('domus-backup', 60);
        $trava->get();

        try {
            $this->expectExceptionMessage('Já existe um backup em andamento');
            $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        } finally {
            $trava->release();
        }
    }

    public function test_restos_de_execucao_interrompida_sao_limpos_na_proxima(): void
    {
        File::ensureDirectoryExists($this->pasta.'/.tmp-99');
        file_put_contents($this->pasta.'/.tmp-99/domus.dump', 'dump sem senha esquecido');
        file_put_contents($this->pasta.'/antigo.zip.parcial', 'pela metade');
        Backup::query()->create(['arquivo' => 'antigo.zip', 'origem' => 'AGENDADO', 'status' => Backup::STATUS_EM_ANDAMENTO, 'iniciadoEm' => now()->subDay()]);

        $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $this->assertDirectoryDoesNotExist($this->pasta.'/.tmp-99');
        $this->assertFileDoesNotExist($this->pasta.'/antigo.zip.parcial');
        $this->assertSame(Backup::STATUS_FALHOU, Backup::query()->where('arquivo', 'antigo.zip')->value('status'));
    }

    public function test_retencao_remove_do_servidor_os_mais_antigos_mas_mantem_o_historico(): void
    {
        config(['backup.retencao' => 2]);

        $backups = [];
        foreach (['2026-11-01', '2026-11-02', '2026-11-03'] as $dia) {
            $this->travelTo($dia.' 23:00');
            $backups[] = $this->rotina()->gerar(Backup::ORIGEM_AGENDADO);
        }

        $this->assertFalse($backups[0]->refresh()->arquivoExiste());
        $this->assertTrue($backups[1]->refresh()->arquivoExiste());
        $this->assertTrue($backups[2]->refresh()->arquivoExiste());
        $this->assertSame(3, Backup::query()->count());
    }

    public function test_dois_backups_no_mesmo_segundo_tem_nomes_distintos(): void
    {
        $this->travelTo('2026-11-30 23:00:00');

        $a = $this->rotina()->gerar(Backup::ORIGEM_AGENDADO);
        $b = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $this->assertNotSame($a->arquivo, $b->arquivo);
        $this->assertTrue($a->refresh()->arquivoExiste() && $b->refresh()->arquivoExiste());
    }

    // --- Verificação ---------------------------------------------------------

    public function test_verificacao_de_backup_integro_registra_a_data(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $resultado = $this->rotina()->verificar($backup->caminho(), $backup);

        $this->assertTrue($resultado['ok']);
        $this->assertSame(4, $resultado['itens']);
        $this->assertNotNull($backup->refresh()->verificadoEm);
    }

    public function test_verificacao_detecta_arquivo_corrompido(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        $conteudo = file_get_contents($backup->caminho());
        $meio = intdiv(strlen($conteudo), 2);
        file_put_contents($backup->caminho(), substr($conteudo, 0, $meio).str_repeat("\0", 32).substr($conteudo, $meio + 32));

        try {
            $resultado = $this->rotina()->verificar($backup->caminho(), $backup);
            $this->assertFalse($resultado['ok']);
        } catch (FalhaBackup) {
            // Corrupção que atinge o diretório do ZIP é recusada já na abertura.
        }
        $this->assertNull($backup->refresh()->verificadoEm);
    }

    public function test_verificacao_detecta_conteudo_adulterado_com_a_senha_certa(): void
    {
        $original = $this->rotina()->gerar(Backup::ORIGEM_MANUAL)->caminho();
        $adulterado = $this->pasta.'/adulterado.zip';
        $this->recompactar($original, $adulterado, fn (string $nome, string $conteudo): string => $nome === 'arquivos/digitalizados/4a/4abcdef.pdf' ? 'certidão trocada' : $conteudo);

        $resultado = $this->rotina()->verificar($adulterado);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('arquivos/digitalizados/4a/4abcdef.pdf', implode(' ', $resultado['problemas']));
    }

    public function test_verificacao_recusa_caminho_malicioso_no_manifesto(): void
    {
        $original = $this->rotina()->gerar(Backup::ORIGEM_MANUAL)->caminho();
        $malicioso = $this->pasta.'/malicioso.zip';
        $this->recompactar($original, $malicioso, function (string $nome, string $conteudo): string {
            if ($nome !== 'manifesto.json') {
                return $conteudo;
            }
            $manifesto = json_decode($conteudo, true);
            $manifesto['arquivos'][0]['caminho'] = 'arquivos/documentos/../../../fora.txt';

            return json_encode($manifesto);
        });

        $resultado = $this->rotina()->verificar($malicioso);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('Caminho inválido', $resultado['problemas'][0]);
    }

    public function test_senha_errada_e_recusada_com_mensagem_clara(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        config(['backup.senha' => 'outra-senha']);

        $this->expectExceptionMessage('A senha configurada não é a deste backup');
        $this->rotina()->verificar($backup->caminho());
    }

    public function test_dump_ilegivel_reprova_a_verificacao(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        $this->postgres->dumpIlegivel = true;

        $resultado = $this->rotina()->verificar($backup->caminho());

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('ler o dump', $resultado['problemas'][0]);
    }

    // --- Tela ----------------------------------------------------------------

    public function test_coordenacao_ve_a_tela_com_os_alertas_iniciais_e_o_menu(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('backup'))
            ->assertOk()
            ->assertSee('Cópia semanal para o HD externo')
            ->assertSee('Nenhum backup automático foi concluído até agora')
            ->assertSee('Ainda não há registro de cópia em HD externo')
            ->assertSee('href="'.route('backup').'" class="list-group-item list-group-item-action active"', false);
    }

    public function test_tela_alerta_quando_falta_a_senha(): void
    {
        config(['backup.senha' => null]);

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('backup'))
            ->assertSee('A senha de backup não está configurada no servidor');
    }

    /** @return array<string, array{0: string}> */
    public static function outrosPapeis(): array
    {
        return [
            'assistente social' => [User::PAPEL_ASSISTENTE_SOCIAL],
            'psicólogo' => [User::PAPEL_PSICOLOGO],
            'médico' => [User::PAPEL_MEDICO],
        ];
    }

    #[DataProvider('outrosPapeis')]
    public function test_outros_papeis_nao_acessam_nada_do_backup(string $papel): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        $this->actingAs($this->usuario($papel));

        $this->get(route('backup'))->assertForbidden();
        $this->post(route('backup.gerar'))->assertForbidden();
        $this->get(route('backup.baixar', $backup))->assertForbidden();
        $this->post(route('backup.verificar', $backup))->assertForbidden();
        $this->post(route('backup.copia', $backup), ['midia' => 'HD 1'])->assertForbidden();
        $this->assertSame(1, Backup::query()->count());
    }

    public function test_gerar_pela_tela(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->from(route('backup'))
            ->post(route('backup.gerar'))
            ->assertRedirect(route('backup'))
            ->assertSessionHas('status');

        $backup = Backup::query()->sole();
        $this->assertSame(Backup::ORIGEM_MANUAL, $backup->origem);
        $this->assertSame(1, (int) $backup->usuario_id);
    }

    public function test_falha_ao_gerar_pela_tela_aparece_como_erro(): void
    {
        $this->postgres->falharExportacao = true;

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->from(route('backup'))
            ->post(route('backup.gerar'))
            ->assertSessionHasErrors(['backup']);
    }

    public function test_download_entrega_o_zip_e_fica_na_auditoria(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $resposta = $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))->get(route('backup.baixar', $backup));

        $resposta->assertOk()->assertDownload($backup->arquivo);
        $this->assertDatabaseHas('audit_logs', ['event' => 'backup_baixado', 'auditable_id' => $backup->id, 'user_id' => 1]);
    }

    public function test_download_de_backup_ja_removido_do_servidor_e_404(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        unlink($backup->caminho());

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))->get(route('backup.baixar', $backup))->assertNotFound();
    }

    public function test_registrar_copia_exige_a_identificacao_do_hd(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR));

        $this->post(route('backup.copia', $backup), ['midia' => ''])->assertSessionHasErrors('midia');
        $this->assertNull($backup->refresh()->copiadoEm);

        $this->post(route('backup.copia', $backup), ['midia' => 'HD 2'])->assertSessionHas('status');
        $backup->refresh();
        $this->assertSame('HD 2', $backup->midiaCopia);
        $this->assertSame(1, (int) $backup->copiado_por);
        $this->assertNotNull($backup->copiadoEm);
    }

    public function test_verificar_pela_tela(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->from(route('backup'))
            ->post(route('backup.verificar', $backup))
            ->assertSessionHas('status');

        $this->assertNotNull($backup->refresh()->verificadoEm);
    }

    // --- Auditoria -----------------------------------------------------------

    public function test_geracao_e_download_ficam_na_auditoria_com_o_nome_do_backup(): void
    {
        // O filtro de privacidade da auditoria descarta chaves chamadas
        // "arquivo"; com ela, os eventos ficavam sem o nome do backup.
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL, $this->usuario(User::PAPEL_COORDENADOR));
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))->get(route('backup.baixar', $backup));

        foreach (['backup_gerado', 'backup_baixado'] as $evento) {
            $valores = $this->evento($evento);
            $this->assertSame($backup->arquivo, $valores['nomeBackup'], "{$evento} sem o nome do backup");
        }
    }

    public function test_verificacao_pela_tela_registra_resultado_e_usuario(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))->post(route('backup.verificar', $backup));

        $log = DB::table('audit_logs')->where('event', 'backup_verificado')->sole();
        $valores = json_decode($log->new_values, true);
        $this->assertSame(1, (int) $log->user_id);
        $this->assertSame((int) $backup->id, (int) $log->auditable_id);
        $this->assertTrue($valores['integro']);
        $this->assertSame('verificacao', $valores['contexto']);
        $this->assertSame(4, $valores['itens']);
    }

    public function test_verificacao_reprovada_tambem_fica_na_auditoria(): void
    {
        // Senha errada nem chega a abrir o arquivo: ainda assim precisa
        // deixar rastro de que a conferência falhou.
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        config(['backup.senha' => 'outra-senha']);

        try {
            $this->rotina()->verificar($backup->caminho(), $backup);
        } catch (FalhaBackup) {
        }

        $valores = $this->evento('backup_verificado');
        $this->assertFalse($valores['integro']);
        $this->assertStringContainsString('senha configurada não é a deste backup', $valores['problemas'][0]);
    }

    public function test_registro_de_copia_fica_na_auditoria_com_o_valor_anterior(): void
    {
        $backup = $this->rotina()->gerar(Backup::ORIGEM_MANUAL);
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR));

        $this->post(route('backup.copia', $backup), ['midia' => 'HD 1']);
        $this->post(route('backup.copia', $backup), ['midia' => 'HD 2']);

        $logs = DB::table('audit_logs')->where('event', 'backup_copia_registrada')->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertNull($logs[0]->old_values);
        $this->assertSame('HD 1', json_decode($logs[0]->new_values, true)['midia']);
        // A linha do backup guarda só a cópia mais recente; a auditoria guarda as duas.
        $this->assertSame('HD 1', json_decode($logs[1]->old_values, true)['midia']);
        $this->assertSame('HD 2', json_decode($logs[1]->new_values, true)['midia']);
        $this->assertSame($backup->arquivo, json_decode($logs[1]->new_values, true)['nomeBackup']);
    }

    // --- Apoio ---------------------------------------------------------------

    /** @return array<string, mixed> valores do único evento com esse nome */
    private function evento(string $evento): array
    {
        return json_decode(DB::table('audit_logs')->where('event', $evento)->sole()->new_values, true);
    }

    private function rotina(): RotinaBackup
    {
        return $this->app->make(RotinaBackup::class);
    }

    /** Recria o ZIP com a mesma senha, permitindo alterar o conteúdo de entradas. */
    private function recompactar(string $origem, string $destino, callable $alterar): void
    {
        $de = new ZipArchive();
        $de->open($origem);
        $de->setPassword(self::SENHA);
        $para = new ZipArchive();
        $para->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        for ($i = 0; $i < $de->numFiles; $i++) {
            $nome = $de->getNameIndex($i);
            $para->addFromString($nome, $alterar($nome, $de->getFromIndex($i)));
            $para->setEncryptionName($nome, ZipArchive::EM_AES_256, self::SENHA);
        }
        $de->close();
        $para->close();
    }

    private function usuario(string $papel): User
    {
        $usuario = new User(['nome' => 'Usuário '.$papel, 'status' => 'ATIVO', 'tipo_usuario' => $papel]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }
}

/** pg_dump/pg_restore de mentira: a suíte roda em SQLite. */
class PostgresFalso extends FerramentasPostgres
{
    public bool $falharExportacao = false;

    public bool $dumpIlegivel = false;

    public function exportar(string $destino): void
    {
        if ($this->falharExportacao) {
            throw new FalhaBackup('Não foi possível exportar o banco: conexão recusada pelo servidor.');
        }
        file_put_contents($destino, 'dump falso do banco');
    }

    public function conferir(string $dump): int
    {
        if ($this->dumpIlegivel || file_get_contents($dump) !== 'dump falso do banco') {
            throw new FalhaBackup('Não foi possível ler o dump do banco: arquivo inválido.');
        }

        return 42;
    }

    public function restaurar(string $dump, string $bancoDestino): void
    {
    }
}
