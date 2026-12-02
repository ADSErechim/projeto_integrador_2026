<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\FichaDocumentosEgresso;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Services\CatalogoDocumentos;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Renderiza cada template de documento a partir do CatalogoDocumentos.
 *
 * Os modelos são montados em memória, sem banco, e o teste para na renderização
 * da view — não gera o PDF. O objetivo é pegar erro de template (campo
 * renomeado, relacionamento ausente, variável que o catálogo deixou de passar)
 * no custo de um teste de unidade; paginação e cabeçalho continuam sendo
 * verificados à vista, com php artisan documento:teste.
 */
class EmissaoDocumentosTest extends TestCase
{
    private CatalogoDocumentos $catalogo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->catalogo = new CatalogoDocumentos();
    }

    public function test_emite_a_ficha_de_acolhimento(): void
    {
        $acolhido = $this->acolhido();
        $acolhido->setRelation('responsaveis', collect([
            new Responsavel(['nomeCompleto' => 'Ivone Antunes', 'grauParentesco' => 'Avó materna', 'tipo_responsavel' => 'FAMILIAR', 'telefone' => '(54) 99814-2207']),
        ]));

        $ficha = new FichaAcolhimento([
            'dataAcolhimento' => '2024-09-12',
            'dataNascimento' => '2013-04-18',
            'idade' => 11,
            'servidorResponsavel' => 'Tatiane Follmann Ourique',
            'orgaoOrigem' => 'Conselho Tutelar de Erechim',
            'motivoAcolhimento' => 'Negligência familiar reiterada',
            'cor' => 'Parda',
            'tatuagem' => false,
            'piercing' => false,
            'cicatriz' => true,
        ]);
        $ficha->id = 1;
        $ficha->setRelation('acolhido', $acolhido);
        $ficha->setRelation('assistenteSocial', new User(['nome' => 'Tatiane Follmann Ourique']));

        $html = $this->renderizar('acolhimento', $ficha);

        $this->assertStringContainsString('Ficha de Acolhimento Institucional', $html);
        $this->assertStringContainsString('Miguel Antunes da Rosa', $html);
        $this->assertStringContainsString('11 anos', $html);
        $this->assertStringContainsString('Ivone Antunes', $html);
        // tipo_responsavel é gravado em caixa alta e precisa sair legível.
        $this->assertStringContainsString('Familiar', $html);
    }

    public function test_a_ficha_traz_o_bloco_absorvido_do_prontuario(): void
    {
        $ficha = $this->fichaMinima([
            'numeroProcessoJudicial' => '5001001-73.2024.8.21.0018',
            'situacaoJuridica' => 'Medida protetiva de acolhimento institucional',
            'peso' => 41.2,
            'altura' => 1.52,
            'condicoesAcolhimento' => 'Bom estado geral de saúde física',
        ]);

        $html = $this->renderizar('acolhimento', $ficha);

        $this->assertStringContainsString('Condições na Chegada', $html);
        $this->assertStringContainsString('Medida protetiva de acolhimento institucional', $html);
        $this->assertStringContainsString('5001001-73.2024.8.21.0018', $html);
        $this->assertStringContainsString('41,2 kg', $html);
        $this->assertStringContainsString('1,52 m', $html);
        $this->assertStringContainsString('Bom estado geral de saúde física', $html);
    }

    public function test_a_ficha_sem_o_bloco_absorvido_marca_lacuna(): void
    {
        // Fichas anteriores à migração cujo acolhido não tinha prontuário
        // ficam com os campos nulos; o documento diz isso em vez de imprimir
        // células vazias.
        $html = $this->renderizar('acolhimento', $this->fichaMinima());

        $this->assertStringContainsString('não registradas', $html);
    }

    public function test_a_ficha_imprime_encaminhamento_e_documentacao_entregue(): void
    {
        $ficha = $this->fichaMinima([
            'horarioAcolhimento' => '22:40:00',
            'encaminhadoPorNome' => 'Rosana Pereira',
            'encaminhadoPorCargo' => 'Conselheira Tutelar',
            'servidorCargo' => 'Educadora Social',
            'responsavelEntrada' => 'Avó materna',
            'documentosEntregues' => [
                'certidao_nascimento' => ['entregue' => true, 'observacao' => 'Matrícula 123'],
                'rg' => ['entregue' => false, 'observacao' => null],
            ],
        ]);

        $html = $this->renderizar('acolhimento', $ficha);

        $this->assertStringContainsString('22:40', $html);
        $this->assertStringContainsString('Rosana Pereira — Conselheira Tutelar', $html);
        $this->assertStringContainsString('Educadora Social', $html);
        $this->assertStringContainsString('Avó materna', $html);
        $this->assertStringContainsString('Matrícula 123', $html);
        // Os dez itens saem, inclusive os que nem foram gravados nesta ficha.
        $this->assertStringContainsString('Certidão de Casamento', $html);
    }

    public function test_ficha_sem_documentacao_gravada_nao_afirma_que_nada_foi_entregue(): void
    {
        // Fichas anteriores à gravação desses dados: imprimir "Não" em cada
        // item afirmaria algo que ninguém registrou.
        $html = $this->renderizar('acolhimento', $this->fichaMinima());

        $this->assertStringContainsString('Documentação e Contas Entregues', $html);
        $this->assertStringContainsString('não registrada', $html);
        $this->assertStringNotContainsString('Certidão de Casamento', $html);
    }

    public function test_a_ficha_de_bebe_mostra_a_idade_em_meses(): void
    {
        $ficha = $this->fichaMinima(['dataNascimento' => '2024-05-02', 'dataAcolhimento' => '2024-09-12']);

        $this->assertStringContainsString('4 meses', $this->renderizar('acolhimento', $ficha));
    }

    public function test_a_assinatura_da_ficha_segue_o_papel_de_quem_registrou(): void
    {
        // A coordenação também registra fichas; o documento não pode
        // atribuir o acolhimento a uma assistente social que não o fez.
        $ficha = $this->fichaMinima();
        $ficha->setRelation('assistenteSocial', new User(['nome' => 'Marlene Chiapinotto Vidor', 'tipo_usuario' => User::PAPEL_COORDENADOR]));

        $this->assertStringContainsString('Coordenador responsável pelo acolhimento', $this->renderizar('acolhimento', $ficha));
    }

    public function test_emite_a_visita_domiciliar(): void
    {
        $visita = new VisitaDomiciliar([
            'familiarEntrevistado' => 'Avó materna - Ivone Antunes',
            'endereco' => 'Rua Sete de Setembro, 1240',
            'objetivoVisita' => 'Avaliar condições de moradia',
            'dataVisita' => '2025-03-31',
            'horario' => '2025-03-31 14:30:00',
            'profissionais' => 'Tatiane Follmann Ourique',
            'anotacoes' => '<p><strong>Residência</strong> em boas condições de habitabilidade.</p><ul><li>Condições observadas</li></ul><script>alert(1)</script>',
        ]);
        $visita->id = 1;
        $visita->setRelation('acolhido', $this->acolhido());
        $visita->setRelation('assistenteSocial', new User(['nome' => 'Tatiane Follmann Ourique']));

        $html = $this->renderizar('visita', $visita);

        $this->assertStringContainsString('Relatório de Visita Domiciliar', $html);
        $this->assertStringContainsString('31/03/2025', $html);
        $this->assertStringContainsString('14:30', $html);
        $this->assertStringContainsString('</strong> em boas condições', $html);
        $this->assertStringContainsString('<strong>Residência</strong>', $html);
        $this->assertStringContainsString('<ul><li>Condições observadas</li></ul>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        // O prontuário foi absorvido pela ficha; a visita identifica o caso só
        // pelo acolhido.
        $this->assertStringNotContainsString('Prontuário', $html);
    }

    public function test_emite_o_documento_de_egresso_com_a_ficha_em_json(): void
    {
        $egresso = $this->egresso(json_encode([
            'documentos' => ['doc_certidao' => '1', 'doc_sus' => '1', 'outros_texto_livre' => 'Boletim escolar'],
            'responsavel_preenchimento' => 'Tatiane Follmann Ourique',
            'responsavel_egresso' => 'Andreia Dallabrida',
            'responsavel_telefone' => '(54) 99854-2073',
        ], JSON_UNESCAPED_UNICODE));

        $html = $this->renderizar('egresso', $egresso);

        $this->assertStringContainsString('Documento de Egresso', $html);
        $this->assertStringContainsString('469 dias', $html);
        $this->assertStringContainsString('Certidão de Nascimento', $html);
        $this->assertStringContainsString('Outros: Boletim escolar', $html);
        $this->assertStringContainsString('Andreia Dallabrida', $html);
        // Documento não marcado continua listado, para que a conferência mostre
        // o que faltou tanto quanto o que foi entregue.
        $this->assertStringContainsString('Título de Eleitor', $html);
    }

    public function test_emite_o_documento_de_egresso_com_a_ficha_em_texto_legado(): void
    {
        // Fichas anteriores ao formulário atual gravaram a lista como texto
        // separado por ponto e vírgula; o documento não pode imprimir JSON cru
        // nem quebrar nesses registros.
        $egresso = $this->egresso('Ficha de acolhimento; Prontuario; Anamnese');

        $html = $this->renderizar('egresso', $egresso);

        $this->assertStringContainsString('Ficha de acolhimento', $html);
        $this->assertStringContainsString('Anamnese', $html);
        $this->assertStringNotContainsString('{', $html);
    }

    public function test_recusa_tipo_sem_template(): void
    {
        // A busca conhece mais tipos do que o catálogo sabe emitir; pedir um
        // deles precisa falhar de forma explícita.
        $this->expectException(InvalidArgumentException::class);

        $this->catalogo->rotulo('anamnese');
    }

    public function test_nomeia_o_arquivo_de_forma_previsivel(): void
    {
        $documento = $this->catalogo->montar('visita', $this->visitaNumerada(7, '2025-03-31'));

        $this->assertSame('visita-domiciliar-007-miguel-antunes-da-rosa', $documento->nomeArquivo);
        $this->assertSame('VISITA DOMICILIAR', $documento->opcoes['titulo_cabecalho']);
    }

    public function test_compoe_o_protocolo_com_prefixo_do_tipo_e_ano_do_documento(): void
    {
        $documento = $this->catalogo->montar('visita', $this->visitaNumerada(7, '2025-03-31'));

        $this->assertSame('VD-0007/2025', $documento->opcoes['referencia']);
    }

    public function test_usa_o_ano_do_fato_registrado_e_nao_o_da_emissao(): void
    {
        // Reimprimir em 2026 uma visita de 2025 tem de devolver o mesmo
        // código: ele vai em via impressa arquivada por vinte anos.
        $this->travelTo('2026-10-14');

        $documento = $this->catalogo->montar('visita', $this->visitaNumerada(7, '2025-03-31'));

        $this->assertSame('VD-0007/2025', $documento->opcoes['referencia']);
    }

    public function test_omite_o_ano_quando_o_registro_nao_tem_data(): void
    {
        $documento = $this->catalogo->montar('visita', $this->visitaNumerada(7, null));

        $this->assertSame('VD-0007', $documento->opcoes['referencia']);
    }

    public function test_distingue_o_protocolo_entre_tipos_com_a_mesma_chave(): void
    {
        // O id 1 existe em todas as tabelas; o prefixo é o que impede que a via
        // impressa de uma visita seja confundida com a de uma ficha.
        $ficha = new FichaAcolhimento(['dataAcolhimento' => '2024-09-12']);
        $ficha->id = 1;
        $ficha->setRelation('acolhido', $this->acolhido());
        $ficha->setRelation('assistenteSocial', null);

        $this->assertSame('FA-0001/2024', $this->catalogo->montar('acolhimento', $ficha)->opcoes['referencia']);
        $this->assertSame('VD-0001/2024', $this->catalogo->montar('visita', $this->visitaNumerada(1, '2024-09-13'))->opcoes['referencia']);
    }

    public function test_o_prontuario_nao_e_mais_emitido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->catalogo->rotulo('prontuario');
    }

    private function visitaNumerada(int $id, ?string $dataVisita): VisitaDomiciliar
    {
        $visita = new VisitaDomiciliar(['dataVisita' => $dataVisita]);
        $visita->id = $id;
        $visita->setRelation('acolhido', $this->acolhido());
        $visita->setRelation('assistenteSocial', null);

        return $visita;
    }

    /** @param  array<string, mixed>  $atributos */
    private function fichaMinima(array $atributos = []): FichaAcolhimento
    {
        $ficha = new FichaAcolhimento($atributos + [
            'dataAcolhimento' => '2024-09-12',
            'dataNascimento' => '2013-04-18',
        ]);
        $ficha->id = 1;
        $ficha->setRelation('acolhido', $this->acolhido());
        $ficha->setRelation('assistenteSocial', null);

        return $ficha;
    }

    private function acolhido(): Acolhido
    {
        $acolhido = new Acolhido([
            'nome' => 'Miguel Antunes da Rosa',
            'cpf' => '533.937.986-85',
            'sexo' => 'M',
            'status' => 'ATIVO',
            'dataEntrada' => '2024-09-12',
            'endereco' => 'Rua São Bento, 780',
        ]);
        $acolhido->id = 1;
        $acolhido->setRelation('fichaAcolhimento', new FichaAcolhimento(['dataNascimento' => '2013-04-18']));
        // Sem isto o catálogo dispara a consulta de responsáveis no banco, que
        // a suíte não cria; cada teste que precisa da lista a substitui.
        $acolhido->setRelation('responsaveis', collect());

        return $acolhido;
    }

    private function egresso(string $listaDocumentos): Egresso
    {
        $ficha = new FichaDocumentosEgresso([
            'dataArquivamento' => '2026-02-23',
            'dataLimiteDocumentos' => '2046-02-23',
            'listaDocumentosAnexos' => $listaDocumentos,
            'statusDocs' => 'COMPLETO',
        ]);
        $ficha->setRelation('coordenador', new User(['nome' => 'Marlene Chiapinotto Vidor']));

        $egresso = new Egresso([
            'dataEgresso' => '2026-02-20',
            'motivoSaida' => 'Reintegração familiar',
            'numeroOficialJudicial' => 'Ofício 401/2026',
            'tempoPermanenciaDias' => 469,
        ]);
        $egresso->id = 1;
        $egresso->setRelation('acolhido', $this->acolhido());
        $egresso->setRelation('fichaDocumentos', $ficha);

        return $egresso;
    }

    private function renderizar(string $tipo, object $registro): string
    {
        $documento = $this->catalogo->montar($tipo, $registro);

        return view($documento->view, $documento->dados)->render();
    }
}
