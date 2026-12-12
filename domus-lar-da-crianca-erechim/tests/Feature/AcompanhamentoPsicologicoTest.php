<?php

namespace Tests\Feature;

use App\Models\AcompanhamentoPsicologico;
use App\Models\Acolhido;
use App\Models\FichaAcolhimento;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Acompanhamento psicológico: registro pelo psicólogo e sigilo na leitura.
 *
 * O ponto central é quem NÃO lê: a equipe social acompanha as evoluções do
 * caso, mas não o conteúdo das sessões de terapia. Foi para isso que o
 * acompanhamento ganhou tabela e Policy próprias.
 */
class AcompanhamentoPsicologicoTest extends TestCase
{
    private const CPF = '529.982.247-25';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documentos');

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
            $table->string('crp')->nullable();
        });
        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf');
            $table->date('dataEntrada')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataAcolhimento')->nullable();
            $table->date('dataNascimento')->nullable();
            $table->string('orgaoOrigem')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });
        Schema::create('Responsavel', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nomeCompleto')->nullable();
            $table->string('grauParentesco')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('AcompanhamentoPsicologico', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataSessao');
            $table->string('horario')->nullable();
            $table->string('modalidade');
            $table->string('tema')->nullable();
            $table->text('relato');
            $table->text('encaminhamentos')->nullable();
            $table->unsignedInteger('acolhido_id');
            $table->unsignedInteger('psicologo_id')->nullable();
        });
        // A busca carrega todos os tipos do acolhido de uma vez; as tabelas
        // precisam existir mesmo vazias.
        foreach (['HistoricoSaude', 'EvolucaoAcolhido', 'HistoricoEscolar', 'Anamnese', 'PlanoIndividualAtendimento', 'Egresso'] as $tabela) {
            Schema::create($tabela, function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('acolhido_id')->nullable();
            });
        }
        Schema::create('VisitaDomiciliar', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('idAcolhido')->nullable();
        });
        Schema::create('DocumentoDigitalizado', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('acolhido_id');
            $table->string('tipo');
            $table->unsignedInteger('registro_id')->nullable();
            $table->date('dataDocumento')->nullable();
        });
        Schema::create('DocumentoGerado', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('tipo', 30);
            $table->unsignedInteger('registro_id');
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->string('protocolo', 30);
            $table->string('hashConteudo', 64);
            $table->string('caminho');
            $table->integer('bytes');
            $table->boolean('vigente')->default(true);
            $table->dateTime('geradoEm');
            $table->unsignedInteger('gerado_por')->nullable();
        });
    }

    // --- Registro -------------------------------------------------------

    public function test_psicologo_alcanca_o_formulario_e_o_menu(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_PSICOLOGO))
            ->get(route('acompanhamento-psicologico'))
            ->assertOk()
            ->assertSee('Registro de Sessão')
            ->assertSee('data-acolhido-lookup', false)
            // O link do menu lateral, marcado como ativo nesta tela.
            ->assertSee('href="'.route('acompanhamento-psicologico').'" class="list-group-item list-group-item-action active"', false);
    }

    /** @return array<string, array{0: string}> */
    public static function papeisSemRegistro(): array
    {
        return [
            'assistente social' => [User::PAPEL_ASSISTENTE_SOCIAL],
            'coordenação' => [User::PAPEL_COORDENADOR],
            'médico' => [User::PAPEL_MEDICO],
        ];
    }

    #[DataProvider('papeisSemRegistro')]
    public function test_outros_papeis_nao_registram_nem_veem_o_menu(string $papel): void
    {
        $this->actingAs($this->usuario($papel))
            ->get(route('acompanhamento-psicologico'))
            ->assertForbidden();

        $this->actingAs($this->usuario($papel))
            ->get(route('home'))
            ->assertDontSee(route('acompanhamento-psicologico'));
    }

    public function test_grava_a_sessao_com_o_psicologo_logado(): void
    {
        $acolhido = $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_PSICOLOGO, 7))
            ->post(route('acompanhamento-psicologico.store'), $this->formulario())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('acompanhamento-psicologico'));

        $sessao = AcompanhamentoPsicologico::query()->firstOrFail();
        $this->assertSame($acolhido->id, (int) $sessao->acolhido_id);
        $this->assertSame(7, (int) $sessao->psicologo_id);
        $this->assertSame('Individual', $sessao->modalidade);
        $this->assertSame('Elaboração de luto', $sessao->tema);
        $this->assertSame('15:00', substr((string) $sessao->horario, 0, 5));
    }

    public function test_recusa_modalidade_fora_da_lista_e_relato_vazio(): void
    {
        $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_PSICOLOGO))
            ->post(route('acompanhamento-psicologico.store'), $this->formulario(['modalidade' => 'Online', 'relato' => 'ok']))
            // A mensagem vem de App\Rules\TextoRicoTamanho, que mede o texto
            // sem a formatação do editor.
            ->assertSessionHasErrors(['modalidade', 'relato' => 'O texto deve conter pelo menos 20 caracteres.']);

        $this->assertSame(0, AcompanhamentoPsicologico::query()->count());
    }

    public function test_recusa_cpf_sem_acolhido(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_PSICOLOGO))
            ->post(route('acompanhamento-psicologico.store'), $this->formulario())
            ->assertSessionHasErrors(['acolhido_cpf' => 'Acolhido não encontrado para o CPF informado.']);
    }

    public function test_auditoria_registra_a_sessao_sem_copiar_o_relato(): void
    {
        // Quem consulta a trilha de auditoria não é necessariamente quem
        // pode ler a sessão.
        $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_PSICOLOGO))
            ->post(route('acompanhamento-psicologico.store'), $this->formulario());

        $log = DB::table('audit_logs')->where('auditable_type', AcompanhamentoPsicologico::class)->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('lembranças', (string) $log->new_values);
        $this->assertStringNotContainsString('Elaboração de luto', (string) $log->new_values);
        $this->assertStringContainsString('conteúdo sigiloso omitido', json_decode((string) $log->new_values, true)['relato']);
        // O resto continua auditável.
        $this->assertSame('Individual', json_decode((string) $log->new_values, true)['modalidade']);
    }

    // --- Leitura --------------------------------------------------------

    /** @return array<string, array{0: string, 1: bool}> */
    public static function leitores(): array
    {
        return [
            'psicólogo' => [User::PAPEL_PSICOLOGO, true],
            'coordenação' => [User::PAPEL_COORDENADOR, true],
            'assistente social' => [User::PAPEL_ASSISTENTE_SOCIAL, false],
            'médico' => [User::PAPEL_MEDICO, false],
        ];
    }

    #[DataProvider('leitores')]
    public function test_so_psicologos_e_coordenacao_leem_a_sessao(string $papel, bool $le): void
    {
        $sessao = $this->sessao();
        $rota = route('documentos.show', ['acolhido' => $sessao->acolhido_id, 'tipo' => 'acompanhamento_psicologico', 'registro' => $sessao->id]);

        $resposta = $this->actingAs($this->usuario($papel))->get($rota);

        $le ? $resposta->assertOk()->assertSee('lembranças do responsável') : $resposta->assertForbidden();
    }

    #[DataProvider('leitores')]
    public function test_a_busca_so_lista_a_sessao_para_quem_pode_ler(string $papel, bool $le): void
    {
        $this->sessao();

        $resposta = $this->actingAs($this->usuario($papel))
            ->get(route('buscar-documento.consultar', ['cpf' => self::CPF]))
            ->assertOk();

        $le ? $resposta->assertSee('Individual — Elaboração de luto') : $resposta->assertDontSee('Elaboração de luto');
    }

    #[DataProvider('leitores')]
    public function test_o_pdf_segue_a_mesma_regra(string $papel, bool $le): void
    {
        $sessao = $this->sessao();

        $resposta = $this->actingAs($this->usuario($papel))
            ->get(route('documentos.pdf', ['tipo' => 'acompanhamento_psicologico', 'registro' => $sessao->id]));

        $le ? $resposta->assertOk()->assertHeader('content-type', 'application/pdf') : $resposta->assertForbidden();
    }

    // --- Ficha de acolhimento -------------------------------------------

    public function test_psicologo_le_a_ficha_mas_nao_registra(): void
    {
        $acolhido = $this->acolhido();
        $ficha = FichaAcolhimento::query()->create(['acolhido_id' => $acolhido->id, 'dataAcolhimento' => '2026-01-05', 'orgaoOrigem' => 'Conselho Tutelar']);
        $psicologo = $this->usuario(User::PAPEL_PSICOLOGO);

        $this->actingAs($psicologo)
            ->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertOk()
            ->assertSee('Conselho Tutelar');

        $this->assertFalse($psicologo->can('create', FichaAcolhimento::class));
        $this->actingAs($psicologo)->get(route('acolhimento'))->assertForbidden();
    }

    // --- Apoio ----------------------------------------------------------

    /**
     * @param  array<string, string>  $sobrescrever
     * @return array<string, string>
     */
    private function formulario(array $sobrescrever = []): array
    {
        return $sobrescrever + [
            'acolhido_cpf' => self::CPF,
            'data_sessao' => '2026-10-05',
            'horario_sessao' => '15:00',
            'modalidade' => 'Individual',
            'tema' => 'Elaboração de luto',
            'relato' => 'Retomou lembranças do responsável falecido, com relato organizado.',
            'encaminhamentos' => 'Manter frequência semanal.',
        ];
    }

    private function acolhido(): Acolhido
    {
        return Acolhido::query()->create(['nome' => 'Gabriel Sintético', 'cpf' => '52998224725', 'status' => 'ATIVO']);
    }

    private function sessao(): AcompanhamentoPsicologico
    {
        $acolhido = $this->acolhido();

        return AcompanhamentoPsicologico::query()->create([
            'acolhido_id' => $acolhido->id,
            'psicologo_id' => null,
            'dataSessao' => '2026-10-05',
            'horario' => '15:00',
            'modalidade' => 'Individual',
            'tema' => 'Elaboração de luto',
            'relato' => 'Retomou lembranças do responsável falecido, com relato organizado.',
        ]);
    }

    private function usuario(string $papel, int $id = 1): User
    {
        $usuario = new User(['nome' => 'Usuário '.$papel, 'status' => 'ATIVO', 'tipo_usuario' => $papel]);
        $usuario->setAttribute('id', $id);

        return $usuario;
    }
}
