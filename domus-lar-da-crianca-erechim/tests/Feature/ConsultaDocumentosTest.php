<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\Anamnese;
use App\Models\DocumentoDigitalizado;
use App\Models\Egresso;
use App\Models\EvolucaoAcolhido;
use App\Models\FichaAcolhimento;
use App\Models\FichaDocumentosEgresso;
use App\Models\HistoricoEscolar;
use App\Models\HistoricoSaude;
use App\Models\PlanoIndividualAtendimento;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Services\ConsultaDocumentos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConsultaDocumentosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('servidorResponsavel')->nullable();
            $table->date('dataNascimento')->nullable();
            $table->string('escola')->nullable();
            $table->integer('idade')->nullable();
            $table->boolean('tatuagem')->nullable();
            $table->string('religiao')->nullable();
            $table->string('cor')->nullable();
            $table->boolean('piercing')->nullable();
            $table->boolean('cicatriz')->nullable();
            $table->string('vestimenta')->nullable();
            $table->text('contatosMundoExterno')->nullable();
            $table->string('orgaoOrigem')->nullable();
            $table->string('numeroProcessoJudicial')->nullable();
            $table->string('situacaoJuridica')->nullable();
            $table->float('peso')->nullable();
            $table->float('altura')->nullable();
            $table->text('condicoesAcolhimento')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('Responsavel', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nomeCompleto')->nullable();
            $table->string('endereco')->nullable();
            $table->string('telefone')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->string('grauParentesco')->nullable();
        });
        Schema::create('HistoricoEscolar', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('anoLetivoAtual')->nullable();
            $table->string('escolaAtual')->nullable();
            $table->string('desempenhoGeral')->nullable();
            $table->string('situacaoMatricula')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('HistoricoSaude', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('tipoSanguineo')->nullable();
            $table->string('alergiasConhecidas')->nullable();
            $table->string('condicoesMedicasCronicas')->nullable();
            $table->string('registroVacinas')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('pediatra_id')->nullable();
        });
        Schema::create('Anamnese', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataEntrevista')->nullable();
            $table->string('historicoFamiliar')->nullable();
            $table->string('desenvolvimentoInfantil')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('psicologo_id')->nullable();
        });
        Schema::create('EvolucaoAcolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataRegistro')->nullable();
            $table->string('parecerProfissional')->nullable();
            $table->string('areaResponsavel')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('profissional_id')->nullable();
        });
        Schema::create('AcompanhamentoPsicologico', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataSessao');
            $table->string('modalidade');
            $table->string('tema')->nullable();
            $table->text('relato');
            $table->unsignedInteger('acolhido_id');
            $table->unsignedInteger('psicologo_id')->nullable();
        });
        Schema::create('PlanoIndividualAtendimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataCriacao')->nullable();
            $table->string('metasReintegracao')->nullable();
            $table->integer('previsaoMeses')->nullable();
            $table->string('status')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('VisitaDomiciliar', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('idAcolhido')->nullable();
            $table->string('familiarEntrevistado')->nullable();
            $table->string('endereco')->nullable();
            $table->string('objetivoVisita')->nullable();
            $table->date('dataVisita')->nullable();
            $table->string('profissionais')->nullable();
            $table->dateTime('horario')->nullable();
            $table->text('anotacoes')->nullable();
        });
        Schema::create('Egresso', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataEgresso')->nullable();
            $table->string('motivoSaida')->nullable();
            $table->string('numeroOficialJudicial')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('FichaDocumentosEgresso', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataArquivamento')->nullable();
            $table->string('listaDocumentosAnexos')->nullable();
            $table->unsignedInteger('egresso_id')->nullable();
        });
        // A consulta carrega os digitalizados junto dos registros do sistema,
        // então a tabela precisa existir mesmo nos testes que não a usam.
        Schema::create('DocumentoDigitalizado', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('acolhido_id');
            $table->string('tipo');
            $table->unsignedInteger('registro_id')->nullable();
            $table->string('descricao')->nullable();
            $table->date('dataDocumento')->nullable();
            $table->string('nomeOriginal');
            $table->string('caminho');
            $table->string('hashArquivo', 64);
            $table->string('mime');
            $table->unsignedInteger('bytes');
            $table->timestamp('enviadoEm')->nullable();
            $table->unsignedInteger('enviado_por')->nullable();
        });
    }

    public function test_search_returns_all_supported_records_and_links_each_record(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);

        $response = $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25']));

        $response->assertOk()
            ->assertSee('Ficha de Acolhimento')
            ->assertSee('Visita Domiciliar')
            ->assertSee('Documento de Egresso')
            ->assertSee(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $acolhido->fichaAcolhimento->id]), false);
        $this->assertSame(4, substr_count($response->getContent(), 'Visualizar'));
    }

    public function test_search_shows_rich_text_as_a_plain_summary(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'dataVisita' => '2026-03-01',
            'objetivoVisita' => '<p>Orientação <strong>importante</strong></p><p>Segundo parágrafo</p>',
        ]);

        $this->get(route('buscar-documento.consultar', [
            'cpf' => '529.982.247-25',
            'tipo' => 'visita',
        ]))
            ->assertOk()
            ->assertSee('Orientação importante Segundo parágrafo')
            ->assertDontSee('&lt;p&gt;')
            ->assertDontSee('&lt;strong&gt;');
    }

    public function test_visit_cpf_lookup_returns_the_name_of_the_acolhido(): void
    {
        $this->actingAs($this->socialWorker());
        $this->acolhido();

        $this->getJson(route('acolhidos.localizar', ['cpf' => '529.982.247-25']))
            ->assertOk()
            ->assertExactJson(['nome' => 'Lara Exemplo']);
    }

    public function test_visit_form_uses_cpf_lookup_and_a_read_only_name_field(): void
    {
        $this->actingAs($this->socialWorker());

        $this->get(route('visita'))
            ->assertOk()
            ->assertSee('CPF do Acolhido')
            ->assertSee('data-acolhido-lookup="'.route('acolhidos.localizar').'"', false)
            ->assertSee('id="acolhido-nome"', false)
            ->assertSee('bg-body-secondary text-body-secondary', false)
            ->assertSee('readonly', false)
            ->assertDontSee('Selecione a criança ou adolescente');
    }

    public function test_visit_cpf_lookup_rejects_invalid_or_unknown_acolhidos(): void
    {
        $this->actingAs($this->socialWorker());
        $this->acolhido();

        $this->getJson(route('acolhidos.localizar', ['cpf' => '111.111.111-11']))
            ->assertUnprocessable();

        $this->getJson(route('acolhidos.localizar', ['cpf' => '111.444.777-35']))
            ->assertNotFound();
    }

    public function test_selected_record_is_read_only_and_cannot_be_opened_under_another_acolhido(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);
        $ficha = $acolhido->fichaAcolhimento;

        $this->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertOk()
            ->assertSee('Somente leitura')
            ->assertSee('Lara Exemplo')
            ->assertSee('Conselho Tutelar')
            ->assertDontSee('acolhimento.store');

        $this->get(route('documentos.show', ['acolhido' => $acolhido->id + 1, 'tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertNotFound();
    }

    public function test_update_route_rejects_writes_while_feature_is_disabled(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);

        $this->patch(route('documentos.update', ['tipo' => 'acolhimento', 'registro' => $acolhido->fichaAcolhimento->id]))
            ->assertForbidden();
    }

    public function test_export_lookup_offers_per_record_download_and_dossie_selection(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);

        $response = $this->get(route('exportar-documento.consultar', [
            'cpf' => '529.982.247-25',
            'tipo' => 'visita',
        ]));

        $response->assertOk()
            ->assertSee('Visita Domiciliar')
            // Cada registro tem download individual...
            ->assertSee(route('documentos.pdf', ['tipo' => 'visita', 'registro' => 1]))
            // ...e entra na seleção do dossiê, que é o propósito desta tela.
            ->assertSee('name="documentos[]"', false)
            ->assertSee(route('documentos.dossie', ['acolhido' => $acolhido->id]))
            ->assertSee('Exportar dossiê (ZIP)');
        $this->assertSame(2, substr_count($response->getContent(), 'Primeira visita') + substr_count($response->getContent(), 'Retorno'));
    }

    public function test_each_supported_record_type_opens_its_read_only_detail(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);

        $ficha = $acolhido->fichaAcolhimento;
        $egresso = $acolhido->egresso;
        $visita = $acolhido->visitasDomiciliares()->first();

        // A ficha mostra também a situação jurídica e as condições na chegada.
        $this->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertOk()
            ->assertSee('Medida protetiva')
            ->assertSee('Chegou com febre');
        $this->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'visita', 'registro' => $visita->id]))
            ->assertOk()->assertSee('Primeira visita');
        $this->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'egresso', 'registro' => $egresso->id]))
            ->assertOk()->assertSee('Reintegração familiar')->assertSee('Doc rg cpf');
    }

    public function test_ficha_results_are_hidden_from_professionals_without_access(): void
    {
        // A ficha é lida pela equipe social, pela coordenação e pelo
        // psicólogo; o médico segue de fora.
        $viewer = new User(['nome' => 'Médica', 'cpf' => '12345678909', 'status' => 'ATIVO', 'tipo_usuario' => User::PAPEL_MEDICO]);
        $viewer->setAttribute('id', 2);
        $this->actingAs($viewer);
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);
        $ficha = $acolhido->fichaAcolhimento;

        $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25']))
            ->assertOk()
            ->assertDontSee(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id]), false);

        $this->get(route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertForbidden();
    }

    public function test_authenticated_user_identity_uses_role_label(): void
    {
        $user = $this->socialWorker();
        $user->nome = 'Joana Ribeiro';
        $this->actingAs($user);

        foreach (['/', '/acolhimento'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('Joana Ribeiro')
                ->assertSee('Assistente Social')
                ->assertDontSee('ASSISTENTE_SOCIAL')
                ->assertSee('JO');
        }
    }

    public function test_export_type_catalog_includes_all_acolhido_document_records(): void
    {
        $this->actingAs($this->coordinator());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);

        HistoricoEscolar::query()->create([
            'anoLetivoAtual' => 2026,
            'escolaAtual' => 'Escola Municipal',
            'acolhido_id' => $acolhido->id,
        ]);
        HistoricoSaude::query()->create([
            'tipoSanguineo' => 'O+',
            'acolhido_id' => $acolhido->id,
        ]);
        Anamnese::query()->create([
            'dataEntrevista' => '2026-02-10',
            'historicoFamiliar' => 'Resumo familiar',
            'acolhido_id' => $acolhido->id,
        ]);
        EvolucaoAcolhido::query()->create([
            'dataRegistro' => '2026-02-11',
            'areaResponsavel' => 'Psicologia',
            'acolhido_id' => $acolhido->id,
        ]);
        PlanoIndividualAtendimento::query()->create([
            'dataCriacao' => '2026-02-12',
            'status' => 'ATIVO',
            'acolhido_id' => $acolhido->id,
        ]);

        // O serviço de consulta continua enxergando todo o acervo do acolhido,
        // inclusive os tipos que ainda não têm tela nem modelo PDF.
        $servico = app(ConsultaDocumentos::class);

        foreach ([
            'historico_escolar' => 'Histórico Escolar',
            'historico_saude' => 'Histórico de Saúde',
            'anamnese' => 'Anamnese',
            'evolucao' => 'Evolução do Acolhido',
            'plano_atendimento' => 'Plano Individual de Atendimento',
            'documentos_egresso' => 'Ficha de Documentos do Egresso',
        ] as $tipo => $rotulo) {
            $encontrados = $servico->buscar('529.982.247-25', $tipo);

            $this->assertNotEmpty($encontrados, "O serviço deveria localizar registros de {$rotulo}.");
            $this->assertSame($rotulo, $encontrados->first()['tipo']);
            // Nenhum deles é exportável: não há template PDF para esses tipos.
            $this->assertFalse($encontrados->first()['exportavel']);
        }

        // A tela de exportação oferece também os tipos que o sistema não
        // emite: eles existem no acervo como documento digitalizado, e a
        // instituição precisa poder exportar tudo que guarda do acolhido.
        $this->get(route('exportar-documento'))
            ->assertOk()
            ->assertSee('Ficha de Acolhimento')
            ->assertDontSee('Prontuário')
            ->assertSee('Visita Domiciliar')
            ->assertSee('Documento de Egresso')
            ->assertSee('Histórico Escolar')
            ->assertSee('Anamnese')
            // A ficha de documentos do egresso segue fora do vocabulário: é
            // produzida pelo próprio sistema, dentro do fluxo de egresso.
            ->assertDontSee('Ficha de Documentos do Egresso');

        // O tipo passa a ser aceito, mas o registro sem arquivo não aparece:
        // não há o que exportar enquanto ninguém digitalizar a via.
        $this->get(route('exportar-documento.consultar', [
            'cpf' => '529.982.247-25',
            'tipo' => 'historico_escolar',
        ]))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertSee('Nenhum registro encontrado');

        // Com a via digitalizada, o mesmo tipo passa a ser exportável.
        DocumentoDigitalizado::query()->create([
            'acolhido_id' => $acolhido->id,
            'tipo' => 'historico_escolar',
            'descricao' => 'Boletim entregue pela escola',
            'nomeOriginal' => 'boletim.pdf',
            'caminho' => 'ab/boletim.pdf',
            'hashArquivo' => str_repeat('b', 64),
            'mime' => 'application/pdf',
            'bytes' => 1024,
            'enviadoEm' => now(),
        ]);

        $this->get(route('exportar-documento.consultar', [
            'cpf' => '529.982.247-25',
            'tipo' => 'historico_escolar',
        ]))
            ->assertOk()
            ->assertSee('Boletim entregue pela escola')
            ->assertDontSee('Nenhum registro encontrado');
    }

    /**
     * Ficha 05/01, visitas 01/02 ("Primeira visita") e 01/03 ("Retorno"),
     * egresso 01/04 — ver recordsFor().
     *
     * @return array<string, array{0: array<string, string>, 1: array<int, string>, 2: array<int, string>}>
     */
    public static function periodos(): array
    {
        return [
            'depois de' => [['data_inicio' => '2026-02-15'], ['Retorno', 'Reintegração familiar'], ['Conselho Tutelar', 'Primeira visita']],
            'antes de' => [['data_fim' => '2026-02-15'], ['Conselho Tutelar', 'Primeira visita'], ['Retorno', 'Reintegração familiar']],
            // Pontas inclusivas: as duas visitas caem exatamente nos limites.
            'entre' => [['data_inicio' => '2026-02-01', 'data_fim' => '2026-03-01'], ['Primeira visita', 'Retorno'], ['Conselho Tutelar', 'Reintegração familiar']],
        ];
    }

    /**
     * @param  array<string, string>  $periodo
     * @param  array<int, string>  $presentes
     * @param  array<int, string>  $ausentes
     */
    #[DataProvider('periodos')]
    public function test_search_filters_by_date_range(array $periodo, array $presentes, array $ausentes): void
    {
        $this->actingAs($this->socialWorker());
        $this->recordsFor($this->acolhido());

        $resposta = $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25'] + $periodo))->assertOk();

        foreach ($presentes as $texto) {
            $resposta->assertSee($texto);
        }
        foreach ($ausentes as $texto) {
            $resposta->assertDontSee($texto);
        }
    }

    public function test_export_applies_the_same_date_range(): void
    {
        $this->actingAs($this->socialWorker());
        $this->recordsFor($this->acolhido());

        $this->get(route('exportar-documento.consultar', ['cpf' => '529.982.247-25', 'data_inicio' => '2026-02-15']))
            ->assertOk()
            ->assertSee('Retorno')
            ->assertDontSee('Primeira visita');
    }

    public function test_records_without_date_stay_visible_under_any_range(): void
    {
        // Não dá para saber se o registro sem data cai no período; escondê-lo
        // faria o documento sumir da busca sem aviso.
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        VisitaDomiciliar::query()->create(['idAcolhido' => $acolhido->id, 'objetivoVisita' => 'Visita sem data']);

        $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25', 'data_inicio' => '2026-01-01', 'data_fim' => '2026-01-31']))
            ->assertOk()
            ->assertSee('Visita sem data');
    }

    public function test_range_rejects_end_before_start(): void
    {
        $this->actingAs($this->socialWorker());

        $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25', 'data_inicio' => '2026-03-01', 'data_fim' => '2026-02-01']))
            ->assertSessionHasErrors(['data_fim' => 'A data final não pode ser anterior à inicial.']);
    }

    public function test_back_link_keeps_every_filter(): void
    {
        // O "Voltar" da tela de leitura refaz a consulta de origem com todos
        // os filtros, inclusive o tipo, que tem o mesmo nome do parâmetro
        // {tipo} da rota de leitura.
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);
        $filtros = ['cpf' => '529.982.247-25', 'tipo' => 'acolhimento', 'data_inicio' => '2026-01-01', 'data_fim' => '2026-01-31'];

        $this->get(route('documentos.show', [
            'acolhido' => $acolhido->id,
            'tipo' => 'acolhimento',
            'registro' => $acolhido->fichaAcolhimento->id,
            'busca' => $filtros,
        ]))
            ->assertOk()
            ->assertSee(e(route('buscar-documento.consultar', $filtros)), false);
    }

    public function test_view_link_from_a_filtered_search_carries_the_filters(): void
    {
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);
        $filtros = ['cpf' => '529.982.247-25', 'tipo' => 'visita', 'data_inicio' => '2026-01-01'];
        $visita = $acolhido->visitasDomiciliares()->first();

        $this->get(route('buscar-documento.consultar', $filtros))
            ->assertOk()
            ->assertSee(e(route('documentos.show', [
                'acolhido' => $acolhido->id,
                'tipo' => 'visita',
                'registro' => $visita->id,
                'busca' => $filtros,
            ])), false);
    }

    public function test_type_filter_offers_the_personal_document_tags(): void
    {
        // As tags que só existem por digitalização precisam poder ser isoladas
        // no filtro, e não só aparecer em "Todos os tipos".
        $this->actingAs($this->socialWorker());
        $acolhido = $this->acolhido();
        $this->recordsFor($acolhido);
        DocumentoDigitalizado::query()->create([
            'acolhido_id' => $acolhido->id,
            'tipo' => 'certidao_nascimento',
            'descricao' => 'Certidão do cartório de Erechim',
            'nomeOriginal' => 'certidao.pdf',
            'caminho' => 'cd/certidao.pdf',
            'hashArquivo' => str_repeat('c', 64),
            'mime' => 'application/pdf',
            'bytes' => 1024,
            'enviadoEm' => now(),
        ]);

        $this->get(route('buscar-documento'))
            ->assertOk()
            ->assertSee('value="certidao_nascimento"', false);

        $this->get(route('buscar-documento.consultar', ['cpf' => '529.982.247-25', 'tipo' => 'certidao_nascimento']))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertSee('Certidão do cartório de Erechim')
            ->assertDontSee('Conselho Tutelar');
    }

    private function socialWorker(): User
    {
        $user = new User(['nome' => 'Assistente Social', 'cpf' => '11144477735', 'status' => 'ATIVO', 'tipo_usuario' => User::PAPEL_ASSISTENTE_SOCIAL]);
        $user->setAttribute('id', 1);

        return $user;
    }

    private function coordinator(): User
    {
        $user = new User(['nome' => 'Coordenação', 'cpf' => '11144477736', 'status' => 'ATIVO', 'tipo_usuario' => User::PAPEL_COORDENADOR]);
        $user->setAttribute('id', 3);

        return $user;
    }

    private function acolhido(): Acolhido
    {
        return Acolhido::query()->create([
            'nome' => 'Lara Exemplo',
            'cpf' => '52998224725',
            'dataEntrada' => '2026-01-05',
            'status' => 'ATIVO',
        ]);
    }

    private function recordsFor(Acolhido $acolhido): void
    {
        FichaAcolhimento::query()->create([
            'dataAcolhimento' => '2026-01-05',
            'servidorResponsavel' => 'Assistente Social',
            'orgaoOrigem' => 'Conselho Tutelar',
            'situacaoJuridica' => 'Medida protetiva',
            'peso' => 32.5,
            'altura' => 1.38,
            'condicoesAcolhimento' => 'Chegou com febre',
            'acolhido_id' => $acolhido->id,
        ]);
        VisitaDomiciliar::query()->create(['idAcolhido' => $acolhido->id, 'dataVisita' => '2026-02-01', 'objetivoVisita' => 'Primeira visita']);
        VisitaDomiciliar::query()->create(['idAcolhido' => $acolhido->id, 'dataVisita' => '2026-03-01', 'objetivoVisita' => 'Retorno']);
        $egresso = Egresso::query()->create([
            'dataEgresso' => '2026-04-01',
            'motivoSaida' => 'Reintegração familiar',
            'acolhido_id' => $acolhido->id,
        ]);
        FichaDocumentosEgresso::query()->create([
            'dataArquivamento' => '2026-04-01',
            'listaDocumentosAnexos' => json_encode(['documentos' => ['doc_rg_cpf' => true]]),
            'egresso_id' => $egresso->id,
        ]);
    }
}
