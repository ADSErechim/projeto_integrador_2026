<?php

/*
|--------------------------------------------------------------------------
| Mensagens de validação em português
|--------------------------------------------------------------------------
|
| O sistema é usado só em português, mas até aqui não havia tradução: toda
| regra sem mensagem própria no controller caía no inglês do Laravel, e com o
| nome técnico do campo ("The motivo acolhimento field is required").
|
| Cobre as regras que os controllers usam hoje. Ao adotar uma regra nova sem
| mensagem própria, acrescentá-la aqui — senão ela volta a aparecer em inglês.
|
| Os nomes de campo ficam em "attributes", no fim do arquivo: é o que troca
| ":attribute" pelo rótulo que a pessoa vê na tela.
|
*/

return [
    'accepted' => 'O campo :attribute precisa ser aceito.',
    'after_or_equal' => 'O campo :attribute deve ser uma data igual ou posterior a :date.',
    'array' => 'O campo :attribute está em formato inválido.',
    'before_or_equal' => 'O campo :attribute deve ser uma data igual ou anterior a :date.',
    'between' => [
        'numeric' => 'O campo :attribute deve estar entre :min e :max.',
        'string' => 'O campo :attribute deve ter entre :min e :max caracteres.',
        'file' => 'O arquivo :attribute deve ter entre :min e :max kilobytes.',
        'array' => 'O campo :attribute deve ter entre :min e :max itens.',
    ],
    'boolean' => 'O campo :attribute deve ser Sim ou Não.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'date' => 'O campo :attribute deve ser uma data válida.',
    'date_format' => 'O campo :attribute deve estar no formato :format.',
    'digits' => 'O campo :attribute deve ter :digits dígitos.',
    'email' => 'O campo :attribute deve ser um e-mail válido.',
    'exists' => 'O valor informado em :attribute não foi encontrado.',
    'file' => 'O campo :attribute deve ser um arquivo.',
    'in' => 'Selecione uma opção válida em :attribute.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => [
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
        'file' => 'O arquivo :attribute não pode ter mais de :max kilobytes.',
        'array' => 'O campo :attribute não pode ter mais de :max itens.',
    ],
    'mimes' => 'O arquivo :attribute deve ser do tipo: :values.',
    'mimetypes' => 'O arquivo :attribute deve ser do tipo: :values.',
    'min' => [
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'string' => 'O campo :attribute deve ter no mínimo :min caracteres.',
        'file' => 'O arquivo :attribute deve ter no mínimo :min kilobytes.',
        'array' => 'O campo :attribute deve ter no mínimo :min itens.',
    ],
    'numeric' => 'O campo :attribute deve ser um número.',
    'regex' => 'O campo :attribute está em formato inválido.',
    'required' => 'Preencha o campo :attribute.',
    'required_if_accepted' => 'Preencha o campo :attribute.',
    'size' => [
        'numeric' => 'O campo :attribute deve ser :size.',
        'string' => 'O campo :attribute deve ter :size caracteres.',
        'file' => 'O arquivo :attribute deve ter :size kilobytes.',
        'array' => 'O campo :attribute deve ter :size itens.',
    ],
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'O valor informado em :attribute já está em uso.',
    'uploaded' => 'Não foi possível enviar o arquivo :attribute. Verifique o tamanho e tente de novo.',

    'custom' => [],

    'attributes' => [
        // Ficha de acolhimento — aba 1
        'data_acolhimento' => 'Data do Acolhimento',
        'horario_acolhimento' => 'Horário',
        'encaminhado_nome' => 'Encaminhado por',
        'encaminhado_cargo' => 'Profissão/Cargo',
        'encaminhado_orgao' => 'Órgão de Origem',
        'servidor_nome' => 'Servidor Responsável pelo Recebimento',
        'servidor_cargo' => 'Cargo do Servidor',
        'motivo_acolhimento' => 'Motivo do Acolhimento',
        'acolhido_processo' => 'Nº do Processo Judicial',
        'acolhido_situacao_juridica' => 'Situação Jurídica',

        // Ficha de acolhimento — aba 2
        'acolhido_nome' => 'Nome do Acolhido(a)',
        'acolhido_cpf' => 'CPF do Acolhido(a)',
        'acolhido_nascimento' => 'Data de Nascimento',
        'acolhido_sexo' => 'Sexo',
        'acolhido_cor' => 'Cor/Raça',
        'acolhido_religiao' => 'Religião',
        'acolhido_escola' => 'Escola',
        'acolhido_responsavel' => 'Responsável pelo Acolhido(a)',
        'acolhido_vestimenta' => 'Vestimenta e Calçado',
        // Sem o "Possui ...?" da tela: o ponto de interrogação colidiria com
        // o ponto final da mensagem.
        'acolhido_tatuagem' => 'Tatuagem',
        'acolhido_piercing' => 'Piercing',
        'acolhido_cicatriz' => 'Cicatriz',
        'acolhido_contatos_externos' => 'Contatos com mundo externo',
        'acolhido_peso' => 'Peso',
        'acolhido_altura' => 'Altura',
        'acolhido_condicoes' => 'Condições do Acolhimento',

        // Ficha de acolhimento — aba 3
        'mae_nome' => 'Nome da Mãe',
        'mae_telefone' => 'Telefone da Mãe',
        'mae_endereco' => 'Endereço da Mãe',
        'pai_nome' => 'Nome do Pai',
        'pai_telefone' => 'Telefone do Pai',
        'pai_endereco' => 'Endereço do Pai',
        'outro_nome' => 'Nome do Outro Familiar',
        'outro_vinculo' => 'Vínculo do Outro Familiar',
        'outro_telefone' => 'Telefone do Outro Familiar',
        'outro_endereco' => 'Endereço do Outro Familiar',

        // Ficha de acolhimento — aba 4
        'documentos' => 'Documentação Entregue',
        'documentos.*.entregue' => 'Entregue',
        'documentos.*.observacao' => 'Número / Observação',

        // Visita domiciliar
        'crianca_cpf' => 'CPF do Acolhido',
        'familiares_entrevistados' => 'Familiares Entrevistados',
        'endereco_visita' => 'Endereço da Visita',
        'objetivo_visita' => 'Objetivo da Visita',
        'data_visita' => 'Data da Visita',
        'horario_visita' => 'Horário',
        'profissionais' => 'Profissionais Participantes',
        'relato_visita' => 'Relato / Observações da Visita',

        // Acompanhamento psicológico (o CPF usa "acolhido_cpf", já acima)
        'data_sessao' => 'Data da Sessão',
        'horario_sessao' => 'Horário',
        'modalidade' => 'Modalidade',
        'tema' => 'Tema / Objetivo da Sessão',
        'relato' => 'Relato da Sessão',
        'encaminhamentos' => 'Encaminhamentos / Próximos Passos',

        // Egresso
        'egresso_cpf' => 'CPF do Acolhido',
        'data_egresso' => 'Data do Egresso',
        'numero_oficial_judicial' => 'Número Judicial',
        'motivo_saida' => 'Motivo da Saída',
        'responsavel_preenchimento' => 'Responsável pelo Preenchimento',
        'responsavel_egresso' => 'Responsável pelo Egresso(a)',
        'responsavel_telefone' => 'Contato Telefônico',

        // Digitalização
        'arquivo' => 'Arquivo Digitalizado',
        'descricao' => 'Descrição / Observação',
        'registro_id' => 'Registro correspondente no sistema',
        'data_documento' => 'Data do Documento',

        // Busca e exportação
        'cpf' => 'CPF',
        'tipo' => 'Tipo de Documento',
        'data_inicio' => 'De',
        'data_fim' => 'Até',

        // Colaboradores e login
        'nome' => 'Nome',
        'sobrenome' => 'Sobrenome',
        'telefone' => 'Telefone',
        'funcao' => 'Função',
        'senha_provisoria' => 'Senha Provisória',
        'senha_atual' => 'Senha Atual',
        'nova_senha' => 'Nova Senha',
        'password' => 'Senha',
    ],
];
