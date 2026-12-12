<?php

/*
|--------------------------------------------------------------------------
| Documentos institucionais (mPDF)
|--------------------------------------------------------------------------
|
| Configuração única dos documentos gerados pelo sistema. Os templates não
| devem repetir margens, fontes ou dados da instituição: tudo vem daqui, para
| que os demais documentos (Anamnese, PIA) nasçam com a mesma
| identidade visual.
|
*/

return [
    'atualizacao_habilitada' => env('DOCUMENTOS_ATUALIZACAO_HABILITADA', true),

    /*
    | Disco onde o acervo de PDFs emitidos é guardado. Definido em
    | config/filesystems.php, privado e fora de public/.
    */
    'disco' => env('DOCUMENTOS_DISCO', 'documentos'),

    /*
    | Versão do layout dos documentos.
    |
    | Entra no cálculo do hash de conteúdo, então INCREMENTAR AQUI invalida
    | todo o acervo: a próxima exportação de cada documento emite uma versão
    | nova com o layout atual, e as anteriores viram histórico.
    |
    | Incrementar sempre que mudar algo que afete a aparência ou o conteúdo
    | impresso — um template em resources/views/documentos, o CSS, o logo ou
    | os dados da instituição. O hash enxerga os dados do registro, não os
    | arquivos do projeto; sem este número uma mudança de template passaria
    | despercebida e documentos velhos continuariam sendo servidos.
    |
    | 1 — layout inicial dos quatro documentos, com protocolo no cabeçalho.
    | 2 — prontuário absorvido pela ficha: a ficha ganha situação jurídica,
    |     condições físicas e idade em meses para menores de um ano; a visita
    |     perde a linha "Prontuário vinculado". A ficha passa a imprimir
    |     horário, encaminhamento, cargo do servidor, responsável na entrada e
    |     a documentação entregue. Cabeçalho com a razão social e o endereço
    |     corretos da instituição.
    | 3 — CPF do acolhido impresso com pontuação; entra o registro de
    |     acompanhamento psicológico.
    | 4 — órgão de origem da ficha impresso com o rótulo do formulário
    |     ("Juizado da Infância e Juventude", e não "Juizado").
    */
    'versao_layout' => 4,

    /*
    |----------------------------------------------------------------------
    | Digitalização (upload de documentos em papel)
    |----------------------------------------------------------------------
    |
    | Acervo paralelo ao de PDFs emitidos: aqui entram documentos que a
    | instituição já tinha em papel e que o sistema nunca gerou. Guardado em
    | disco próprio — ver a justificativa em config/filesystems.php.
    */
    'digitalizacao' => [
        'disco' => env('DIGITALIZACAO_DISCO', 'digitalizados'),

        // Teto por arquivo: 25 MB, o mesmo valor anunciado na tela de envio.
        // A instituição tem documentos de até 25 páginas, que em PDF de
        // multifuncional sem compressão passam folgadamente de 5 MB.
        // ATENÇÃO: o teto real é o do PHP — upload_max_filesize e
        // post_max_size precisam acompanhar, ou a requisição falha antes de
        // chegar na validação, com mensagem pior.
        'max_kilobytes' => (int) env('DIGITALIZACAO_MAX_KB', 25600),

        /*
        | Formatos aceitos.
        |
        | JPEG e PNG entram porque a digitalização inicial é feita em massa,
        | muitas vezes com a câmera do celular; exigir conversão prévia
        | travaria o trabalho. Os arquivos são guardados como chegaram.
        */
        'extensoes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'mimes' => ['application/pdf', 'image/jpeg', 'image/png'],

        /*
        | Vocabulário das tags.
        |
        | Reúne três famílias com origens distintas. A primeira são os tipos
        | que o próprio sistema emite: digitalizá-los serve para arquivar o
        | papel anterior à implantação e as vias assinadas à caneta.
        |
        | A segunda são os tipos que o esquema modela mas que o sistema NÃO
        | produz — não há formulário para eles e não está previsto criar um.
        | Para esses, a digitalização não é uma ponte temporária: é a única
        | porta de entrada. O histórico escolar, por exemplo, é emitido pela
        | escola e nunca será gerado aqui.
        |
        | Os rótulos espelham ConsultaDocumentos::TIPOS de propósito, para que
        | o escaneado e o registro do sistema apareçam com o mesmo nome na
        | busca. Ao incluir uma tag aqui, acrescentar também o caso
        | correspondente em DocumentoDigitalizadoPolicy::permitePorTipo(),
        | sob pena de o documento ficar invisível para todos menos a
        | coordenação.
        |
        | A terceira são os documentos pessoais do acolhido, produzidos por
        | terceiros (cartório, instituto de identificação, rede de saúde).
        | Também só entram por digitalização.
        */
        'tipos' => [
            // Emitidos pelo sistema. Escaneados de prontuário entram como
            // ficha de acolhimento, que absorveu o conteúdo dele.
            'acolhimento' => 'Ficha de Acolhimento',
            'visita' => 'Visita Domiciliar',
            'acompanhamento_psicologico' => 'Acompanhamento Psicológico',
            'egresso' => 'Documento de Egresso',

            // Modelados pelo esquema, mas sem formulário: entram só por aqui.
            'anamnese' => 'Anamnese',
            'historico_saude' => 'Histórico de Saúde',
            'evolucao' => 'Evolução do Acolhido',
            'plano_atendimento' => 'Plano Individual de Atendimento',
            'historico_escolar' => 'Histórico Escolar',

            // Documentos pessoais do acolhido, produzidos por terceiros.
            'certidao_nascimento' => 'Certidão de Nascimento',
            'identidade' => 'Carteira de Identidade',
            'carteira_vacinacao' => 'Carteira de Vacinação',
            'receita_medica' => 'Receita Médica',
        ],
    ],

    /*
    | Diretório temporário do mPDF.
    |
    | Precisa ficar FORA de vendor/: "composer install" apaga aquele diretório e
    | ele nem sempre é gravável pelo usuário do Apache. O diretório precisa
    | existir previamente — o mPDF não o cria — e deve ser exclusivo, porque o
    | mPDF faz limpeza automática de arquivos antigos no que for apontado aqui.
    */
    'temp_dir' => storage_path('app/mpdf-temp'),

    // Saída do comando de teste. Fora de public/: os documentos trazem dados
    // sensíveis de menores e não podem ser servidos por URL direta.
    'dir_saida_teste' => storage_path('app/documentos-teste'),

    // Com debug ligado o mPDF reclama de CSS que não entende, em vez de
    // ignorar em silêncio. Manter ligado em desenvolvimento.
    'debug' => (bool) env('MPDF_DEBUG', false),

    'instituicao' => [
        // Nome de uso, em destaque no cabeçalho. A razão social vem logo
        // abaixo, em letra menor: em 12pt negrito ela não cabe numa linha ao
        // lado do logo e do título do documento.
        'nome' => 'Lar da Criança',
        // Denominação jurídica. É a que identifica a entidade nos documentos
        // que vão à Vara e ao Ministério Público, por isso também assina os
        // documentos e consta como autora nos metadados do PDF.
        'razao_social' => 'Associação Beneficente Lar da Criança Edir Bisognin Goelzer',
        'descricao' => 'Serviço de Acolhimento Institucional para Crianças e Adolescentes',
        'endereco' => 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS — CEP 99704-440',
        // Caminho absoluto do sistema de arquivos. Nunca URL HTTP: o mPDF tem
        // problemas conhecidos ao buscar recursos externos, e num servidor de
        // rede fechada a aplicação requisitando a si mesma pode travar.
        'logo' => resource_path('img/logo-lar-crianca.png'),
    ],

    /*
    | Geometria da página, em milímetros.
    |
    | ATENÇÃO à relação entre margin_top e margin_header: no mPDF o cabeçalho é
    | desenhado DENTRO da margem superior, não acima dela. margin_header é a
    | distância do topo da folha até o cabeçalho; margin_top é onde o corpo
    | começa. Se margin_top for menor que margin_header + altura do cabeçalho,
    | o texto sobe por cima do timbre.
    */
    'pagina' => [
        'mode' => 'utf-8',
        'format' => 'A4',
        'margin_left' => 18,
        'margin_right' => 15,
        'margin_top' => 38,
        'margin_bottom' => 18,
        'margin_header' => 8,
        'margin_footer' => 8,
        'default_font' => 'dejavusans',
        'default_font_size' => 9,
    ],

    'metadados' => [
        'autor' => 'Associação Beneficente Lar da Criança Edir Bisognin Goelzer',
        'criador' => 'Sistema Domus',
    ],
];
