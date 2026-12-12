<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\User;
use App\Services\RelatorioGerencial;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Relatórios da coordenação.
 *
 * Cenário, com "hoje" fixo em 28/11/2026:
 *   Ana     F  entrou 10/01/2024, segue acolhida      nasceu 01/03/2015
 *              Conselho Tutelar, "Medida protetiva de acolhimento institucional"
 *   Bruno   M  entrou 01/06/2025, saiu 20/12/2025      nasceu 15/01/2008 (17 na saída)
 *              Juizado, a mesma situação digitada em minúsculas
 *              saiu por "Reintegração à família de origem", após 202 dias
 *   Caio    —  entrou 01/03/2026, segue acolhido      nasceu 01/09/2025 (sem sexo)
 *              sem órgão, "Apto à adoção"
 *   Dora       sem data de entrada nem ficha
 */
class RelatorioTest extends TestCase
{
    private const HOJE = '2026-11-28';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf')->nullable();
            $table->date('dataEntrada')->nullable();
            $table->string('sexo')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataAcolhimento')->nullable();
            $table->date('dataNascimento')->nullable();
            $table->string('orgaoOrigem')->nullable();
            $table->string('situacaoJuridica')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('Egresso', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataEgresso')->nullable();
            $table->string('motivoSaida')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });

        $this->acolhido('Ana', '2024-01-10', 'F', '2015-03-01', 'Conselho Tutelar', 'Medida protetiva de acolhimento institucional');
        $bruno = $this->acolhido('Bruno', '2025-06-01', 'M', '2008-01-15', 'Juizado', ' medida protetiva de acolhimento institucional');
        Egresso::query()->create(['acolhido_id' => $bruno->id, 'dataEgresso' => '2025-12-20', 'motivoSaida' => 'Reintegração à família de origem']);
        $this->acolhido('Caio', '2026-03-01', null, '2025-09-01', null, 'Apto à adoção');
        Acolhido::query()->create(['nome' => 'Dora']);

        DB::table('Usuario')->insert([
            ['nome' => 'Coord', 'tipo_usuario' => User::PAPEL_COORDENADOR, 'status' => 'ATIVO'],
            ['nome' => 'Social A', 'tipo_usuario' => User::PAPEL_ASSISTENTE_SOCIAL, 'status' => 'ATIVO'],
            ['nome' => 'Social B', 'tipo_usuario' => User::PAPEL_ASSISTENTE_SOCIAL, 'status' => 'INATIVO'],
            // Status nulo conta como ativo, como em User::estaAtivo().
            ['nome' => 'Psi', 'tipo_usuario' => User::PAPEL_PSICOLOGO, 'status' => null],
        ]);
    }

    // --- Regras de período ---------------------------------------------

    /** @return array<string, array{0: ?string, 1: ?string, 2: int, 3: int}> */
    public static function periodos(): array
    {
        return [
            // Retrato de hoje: Bruno já saiu; egressos são todos os registrados.
            'sem datas' => [null, null, 2, 1],
            // Ana já estava e Bruno passou pela casa em 2025; Caio só entra em 2026.
            'entre' => ['2025-01-01', '2025-12-31', 2, 1],
            // Desde sempre até o fim de 2024: só Ana tinha entrado.
            'só até' => [null, '2024-12-31', 1, 0],
            // De 2026 até hoje: Bruno saiu antes do início.
            'só de' => ['2026-01-01', null, 2, 0],
        ];
    }

    #[DataProvider('periodos')]
    public function test_conta_quem_esteve_acolhido_no_periodo(?string $de, ?string $ate, int $acolhidos, int $egressos): void
    {
        $relatorio = $this->gerar($de, $ate);

        $this->assertSame($acolhidos, $relatorio['acolhidos']);
        $this->assertSame($egressos, $relatorio['egressos']);
    }

    public function test_acolhido_sem_data_de_entrada_fica_fora_e_e_contado_a_parte(): void
    {
        $this->assertSame(1, $this->gerar(null, null)['semDataEntrada']);
    }

    public function test_entrada_registrada_so_na_ficha_tambem_conta(): void
    {
        // Registros antigos podem ter a data só na ficha.
        $eva = Acolhido::query()->create(['nome' => 'Eva']);
        FichaAcolhimento::query()->create(['acolhido_id' => $eva->id, 'dataAcolhimento' => '2026-05-01']);

        $relatorio = $this->gerar(null, null);

        $this->assertSame(3, $relatorio['acolhidos']);
        $this->assertSame(1, $relatorio['semDataEntrada']);
    }

    // --- Perfil ----------------------------------------------------------

    public function test_faixas_etarias_do_censo_suas(): void
    {
        $faixas = $this->gerar(null, null)['faixasEtarias'];

        $this->assertSame(1, $faixas['6 a 11 anos']);   // Ana, 11 anos
        $this->assertSame(1, $faixas['0 a 2 anos']);    // Caio, 1 ano
        $this->assertSame(0, $faixas['15 a 17 anos']);  // Bruno já saiu
    }

    public function test_egresso_e_contado_pela_idade_na_saida(): void
    {
        // Bruno saiu com 17 anos; no fim do período (hoje) teria 18. A
        // distribuição apresentada no relatório contempla somente menores.
        $faixas = $this->gerar('2025-01-01', null)['faixasEtarias'];

        $this->assertSame(1, $faixas['15 a 17 anos']);
        $this->assertArrayNotHasKey('18 anos ou mais', $faixas);
    }

    public function test_sexo_com_nao_informado(): void
    {
        $this->assertSame(
            ['Feminino' => 1, 'Masculino' => 0, 'Não informado' => 1],
            $this->gerar(null, null)['sexos'],
        );
    }

    public function test_orgao_de_origem_com_os_rotulos_do_formulario(): void
    {
        // Período de 2025 em diante: Ana, Bruno e Caio.
        $this->assertSame(
            ['Conselho Tutelar' => 1, 'Juizado da Infância e Juventude' => 1, 'CRAS / CREAS' => 0, 'Outro' => 0, 'Não informado' => 1],
            $this->gerar('2025-01-01', null)['orgaosOrigem'],
        );
    }

    public function test_situacao_juridica_agrupa_grafias_da_mesma_situacao(): void
    {
        // A de Bruno foi digitada em minúsculas e com espaço: é a mesma linha.
        $this->assertSame(
            ['Medida protetiva de acolhimento institucional' => 2, 'Apto à adoção' => 1],
            $this->gerar('2025-01-01', null)['situacoesJuridicas'],
        );
    }

    public function test_egressos_por_motivo_de_saida(): void
    {
        $this->assertSame(['Reintegração à família de origem' => 1], $this->gerar(null, null)['motivosSaida']);
        // Nenhuma saída em 2026.
        $this->assertSame([], $this->gerar('2026-01-01', null)['motivosSaida']);
    }

    public function test_permanencia_media(): void
    {
        $permanencia = $this->gerar(null, null)['permanencia'];

        // Bruno: 01/06/2025 a 20/12/2025.
        $this->assertSame(['media' => 202.0, 'quantidade' => 1], $permanencia['egressos']);
        // Ana (1053 dias) e Caio (272 dias) até hoje.
        $this->assertSame(['media' => 662.5, 'quantidade' => 2], $permanencia['atuais']);
    }

    /** @return array<string, array{0: ?float, 1: string}> */
    public static function duracoes(): array
    {
        return [
            'sem dado' => [null, '—'],
            'um dia' => [1.0, '1 dia'],
            'dias' => [20.0, '20 dias'],
            'meses' => [202.0, '7 meses'],
            'um ano exato' => [365.0, '1 ano'],
            'anos e meses' => [662.5, '1 ano e 10 meses'],
        ];
    }

    #[DataProvider('duracoes')]
    public function test_duracao_por_extenso(?float $dias, string $esperado): void
    {
        $this->assertSame($esperado, RelatorioGerencial::duracao($dias));
    }

    // --- Exportação --------------------------------------------------------

    public function test_exporta_planilha_para_o_excel_em_portugues(): void
    {
        $resposta = $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('relatorios.exportar', ['formato' => 'csv', 'data_inicio' => '2025-01-01', 'data_fim' => '2025-12-31']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $resposta->getContent();
        // BOM de UTF-8: sem ele o Excel lê os acentos errado.
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertStringContainsString('Período;"De 01/01/2025 a 31/12/2025"', $csv);
        $this->assertStringContainsString('"Acolhidos no período";2', $csv);
        $this->assertStringContainsString('"Egressos por motivo de saída"', $csv);
        $this->assertStringContainsString('"Reintegração à família de origem";1;100,0%', $csv);
        $this->assertStringContainsString('"Juizado da Infância e Juventude";1;50,0%', $csv);
    }

    public function test_exporta_pdf_e_registra_na_auditoria(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('relatorios.exportar', ['formato' => 'pdf', 'funcionarios' => 'todos']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $log = DB::table('audit_logs')->where('event', 'relatorio_exportado')->first();
        $this->assertNotNull($log);
        $this->assertSame(['formato' => 'pdf', 'funcionarios' => 'todos'], json_decode((string) $log->new_values, true));
    }

    public function test_o_template_do_pdf_traz_as_secoes(): void
    {
        $html = view('documentos.relatorio-gerencial', [
            'relatorio' => $this->gerar('2025-01-01', '2025-12-31'),
            'descricaoPeriodo' => 'De 01/01/2025 a 31/12/2025',
            'instituicao' => config('documentos.instituicao'),
        ])->render();

        foreach (['Indicadores', 'Acolhidos por faixa etária', 'Acolhidos por órgão de origem', 'Acolhidos por situação jurídica', 'Egressos por motivo de saída', 'Funcionários por Função', '7 meses'] as $trecho) {
            $this->assertStringContainsString($trecho, $html);
        }
    }

    #[DataProvider('outrosPapeis')]
    public function test_outros_papeis_nao_exportam(string $papel): void
    {
        $this->actingAs($this->usuario($papel))
            ->get(route('relatorios.exportar', ['formato' => 'csv']))
            ->assertForbidden();
    }

    // --- Funcionários -----------------------------------------------------

    public function test_funcionarios_somente_ativos_e_todos(): void
    {
        $ativos = $this->gerar(null, null, true)['funcionarios'];
        $todos = $this->gerar(null, null, false)['funcionarios'];

        $this->assertSame(3, $ativos['total']);
        $this->assertSame(4, $todos['total']);
        $this->assertSame(['ativos' => 1, 'inativos' => 1], $todos['porFuncao']['Assistente Social']);
        // Função sem ninguém aparece zerada, e não some da tabela.
        $this->assertSame(['ativos' => 0, 'inativos' => 0], $todos['porFuncao']['Médico']);
    }

    // --- Tela -------------------------------------------------------------

    public function test_coordenacao_ve_a_tela_e_o_menu(): void
    {
        $this->travelTo(self::HOJE);

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('relatorios', ['funcionarios' => 'todos']))
            ->assertOk()
            ->assertSee('Situação em 28/11/2026')
            ->assertSee('Acolhidos hoje')
            ->assertSee('data-indicador="acolhidos">2<', false)
            ->assertSee('data-indicador="funcionarios">4<', false)
            ->assertSee('Inativos')
            ->assertSee('href="'.route('relatorios').'" class="list-group-item list-group-item-action active"', false);
    }

    public function test_tela_descreve_o_periodo_filtrado(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('relatorios', ['data_inicio' => '2025-01-01', 'data_fim' => '2025-12-31']))
            ->assertOk()
            ->assertSee('De 01/01/2025 a 31/12/2025')
            ->assertSee('Acolhidos no período')
            ->assertSee('Egressos no período');
    }

    public function test_recusa_data_final_anterior_a_inicial(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('relatorios', ['data_inicio' => '2025-12-31', 'data_fim' => '2025-01-01']))
            ->assertSessionHasErrors(['data_fim' => 'A data final não pode ser anterior à inicial.']);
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
    public function test_outros_papeis_nao_acessam_nem_veem_o_menu(string $papel): void
    {
        $this->actingAs($this->usuario($papel))->get(route('relatorios'))->assertForbidden();
        $this->actingAs($this->usuario($papel))->get(route('home'))->assertDontSee(route('relatorios'));
    }

    // --- Apoio ------------------------------------------------------------

    private function acolhido(string $nome, string $entrada, ?string $sexo, string $nascimento, ?string $orgao = null, ?string $situacao = null): Acolhido
    {
        $acolhido = Acolhido::query()->create(['nome' => $nome, 'dataEntrada' => $entrada, 'sexo' => $sexo]);
        FichaAcolhimento::query()->create([
            'acolhido_id' => $acolhido->id,
            'dataAcolhimento' => $entrada,
            'dataNascimento' => $nascimento,
            'orgaoOrigem' => $orgao,
            'situacaoJuridica' => $situacao,
        ]);

        return $acolhido;
    }

    /** @return array<string, mixed> */
    private function gerar(?string $de, ?string $ate, bool $somenteAtivos = true): array
    {
        return app(RelatorioGerencial::class)->gerar(
            $de === null ? null : CarbonImmutable::parse($de),
            $ate === null ? null : CarbonImmutable::parse($ate),
            $somenteAtivos,
            CarbonImmutable::parse(self::HOJE),
        );
    }

    private function usuario(string $papel): User
    {
        $usuario = new User(['nome' => 'Usuário '.$papel, 'status' => 'ATIVO', 'tipo_usuario' => $papel]);
        $usuario->setAttribute('id', 99);

        return $usuario;
    }
}
