-- =====================================================================
-- Dados sintéticos de domínio — Sistema Domus
-- Associação Beneficente Lar da Criança Edir Bisognin Goelzer (Erechim/RS)
-- Projeto Integrador — IFRS Campus Erechim
--
-- Executado por Database\Seeders\DomainSeeder, normalmente via
--     php artisan migrate:fresh --seed
--
-- CONTEÚDO 100% FICTÍCIO. Nomes, CPFs, endereços, telefones e números de
-- processo não correspondem a pessoas reais. Os CPFs têm dígitos
-- verificadores válidos só para exercitar as validações do sistema.
--
-- Reflete o esquema após as migrations de 2026-11-27: sem a tabela
-- Prontuario (absorvida pela FichaAcolhimento), com histórico de saúde e
-- evoluções ligados direto ao acolhido e com os campos da ficha que antes
-- eram descartados. AO MUDAR O ESQUEMA, ATUALIZAR ESTE ARQUIVO NO MESMO
-- COMMIT — foi a seed fora do controle de versão que quebrou com a
-- primeira mudança de estrutura.
--
-- Valores de lista seguem as constantes dos modelos:
--   FichaAcolhimento::RELIGIOES, FichaAcolhimento::DOCUMENTOS_ENTREGUES,
--   Egresso::MOTIVOS_SAIDA e as opções de órgão de origem da ficha.
--
-- Todos os profissionais entram com a senha Domus@123 (hash bcrypt abaixo).
-- Os dois médicos estão INATIVOS, como na instituição hoje: seguem como
-- autores do que registraram, mas não acessam o sistema. Para testar o
-- papel de médico, use o "Medico de Teste" de UsuariosTesteSeeder.
--
-- Volume: 7 profissionais, 10 acolhidos (7 ativos, 1 em aproximação para
-- adoção, 2 egressos), os documentos de cada um e 20 sessões de
-- acompanhamento psicológico.
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- Usuario (7)
-- ---------------------------------------------------------------------
INSERT INTO "Usuario" ("id", "nome", "cpf", "email", "senha", "telefone", "status", "dataCadastro", "dataAtualizado", "tipo_usuario", "crm", "especialidade", "cress", "crp", "matriculaFuncional") VALUES
    (1, 'Marlene Chiapinotto Vidor', '17478442412', 'marlene.vidor@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99914-0233', 'ATIVO', '2019-03-11', '2026-06-30', 'COORDENADOR', NULL, NULL, NULL, NULL, 'LCE-2019-0031'),
    (2, 'Tatiane Follmann Ourique', '65217561769', 'tatiane.ourique@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99927-1845', 'ATIVO', '2021-07-05', '2026-06-30', 'ASSISTENTE_SOCIAL', NULL, NULL, 'CRESS/RS 12345', NULL, 'LCE-2021-0064'),
    (3, 'Douglas Reginatto Alves', '95927892663', 'douglas.alves@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99836-0177', 'ATIVO', '2023-02-20', '2026-06-30', 'ASSISTENTE_SOCIAL', NULL, NULL, 'CRESS/RS 13987', NULL, 'LCE-2023-0102'),
    (4, 'Camila Zanatta Bordignon', '11040501290', 'camila.bordignon@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99950-3362', 'ATIVO', '2020-08-17', '2026-06-30', 'PSICOLOGO', NULL, 'Psicologia Clínica Infantil', NULL, 'CRP 07/145820', 'LCE-2020-0048'),
    (5, 'Eduardo Perondi Lazzarotto', '34810826813', 'eduardo.lazzarotto@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99881-7450', 'ATIVO', '2024-04-08', '2026-06-30', 'PSICOLOGO', NULL, 'Psicologia do Desenvolvimento', NULL, 'CRP 07/162204', 'LCE-2024-0119'),
    (6, 'Simone Bortolotto Frare', '06674009407', 'simone.frare@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99962-8031', 'INATIVO', '2020-10-26', '2026-10-01', 'MEDICO', 'CRM/RS 38214', 'Pediatria Geral', NULL, NULL, 'LCE-2020-0052'),
    (7, 'Rodrigo Menegat Schuinski', '80891416927', 'rodrigo.schuinski@larcrianca.local', '$2y$12$gpGZe3tkv4G6gmcQQKDJY.txyVkeJ7ac3V.BHdMz00XyKSUld1T0a', '(54) 99874-5519', 'INATIVO', '2025-01-13', '2026-10-01', 'MEDICO', 'CRM/RS 41776', 'Pediatria e Puericultura', NULL, NULL, 'LCE-2025-0133');

-- ---------------------------------------------------------------------
-- Acolhido (10)
-- ---------------------------------------------------------------------
INSERT INTO "Acolhido" ("id", "nome", "cpf", "dataEntrada", "sexo", "status", "endereco") VALUES
    (1, 'Miguel Antunes da Rosa', '53393798685', '2024-09-12', 'M', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (2, 'Sofia Bergamin Lopes', '33472299592', '2025-03-03', 'F', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (3, 'Ana Clara Weber', '43765101494', '2023-06-14', 'F', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (4, 'Pedro Henrique Sartori', '03346318826', '2025-08-21', 'M', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (5, 'Larissa Kunzler de Oliveira', '02220299511', '2025-09-02', 'F', 'EM_ACOMPANHAMENTO_ADOCAO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (6, 'Gabriel Fontana Ribeiro', '08267086250', '2024-02-19', 'M', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (7, 'Isabela Moraes Prestes', '30485626055', '2026-01-15', 'F', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS'),
    (8, 'Nicolas Dallabrida Souza', '25552710150', '2024-11-08', 'M', 'EGRESSO', 'Rua Pedro Álvares Cabral, 356 — Progresso, Erechim/RS'),
    (9, 'Helena Marchiori Cunha', '74520726000', '2025-01-27', 'F', 'EGRESSO', 'Rua das Hortênsias, 88 — Atlântico, Erechim/RS'),
    (10, 'Rafael Bortolini Machado', '19258425766', '2026-04-05', 'M', 'ATIVO', 'Rua Anita Garibaldi, 870 — Bairro Linho, Erechim/RS');

-- ---------------------------------------------------------------------
-- FichaAcolhimento (10)
--
-- Inclui o bloco que veio do prontuário (situação jurídica, peso, altura,
-- condições) e os campos que a tela coletava e antes não gravava
-- (horário, encaminhamento, cargo do servidor, responsável na entrada,
-- documentação entregue). A documentação traz sempre os dez itens, como a
-- aplicação grava: entregue ou não, com observação opcional.
-- ---------------------------------------------------------------------
INSERT INTO "FichaAcolhimento" ("id", "dataAcolhimento", "horarioAcolhimento", "encaminhadoPorNome", "encaminhadoPorCargo", "orgaoOrigem", "servidorResponsavel", "servidorCargo", "motivoAcolhimento", "numeroProcessoJudicial", "situacaoJuridica", "dataNascimento", "idade", "cor", "religiao", "escola", "responsavelEntrada", "vestimenta", "tatuagem", "piercing", "cicatriz", "contatosMundoExterno", "peso", "altura", "condicoesAcolhimento", "documentosEntregues", "acolhido_id", "assistente_social_id") VALUES
    (1, '2024-09-12', '16:40', 'Rosana Pereira Dalla Costa', 'Conselheiro(a) Tutelar', 'Conselho Tutelar', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Negligência familiar reiterada, com prejuízo à frequência escolar.', '5001001-73.2024.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2013-04-18', 11, 'Parda', 'Católica', 'EMEF Nossa Senhora Aparecida', 'Cleusa Antunes da Rosa (genitora)',
        'Chegou com uniforme escolar e mochila com pertences pessoais.', FALSE, FALSE, TRUE,
        'Mantém contato telefônico semanal com a avó materna.', 41.2, 1.52,
        'Bom estado geral de saúde física; retraimento social nas primeiras semanas.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Matrícula 0975 0101 55 2013 1 00045 123 0012345 67"},"rg":{"entregue":true,"observacao":"8123456781 SSP/RS"},"cpf":{"entregue":true,"observacao":"533.937.986-85"},"cartao_sus":{"entregue":true,"observacao":"898001234567891"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        1, 2),
    (2, '2025-03-03', '21:15', 'Jaqueline Tomazzoni', 'Assistente Social', 'CRAS', 'Douglas Reginatto Alves', 'Assistente Social',
        'Abandono; genitores não localizados no momento do acolhimento.', '5001002-12.2025.8.21.0018', 'Ação de destituição do poder familiar em curso',
        '2018-11-05', 6, 'Branca', 'Não sabe informar', 'EMEF Vila Nova', 'Não identificado',
        'Chegou com roupas em tamanho inadequado, substituídas pela instituição.', FALSE, TRUE, FALSE,
        'Sem contatos externos autorizados até o momento.', 22.8, 1.21,
        'Desnutrição leve na entrada, revertida em quatro meses de acompanhamento.',
        '{"certidao_nascimento":{"entregue":false,"observacao":"Segunda via solicitada ao cartório"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":false,"observacao":null},"cartao_sus":{"entregue":false,"observacao":null},"cartao_vacina":{"entregue":false,"observacao":"Não localizado"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        2, 3),
    (3, '2023-06-14', '10:05', 'Valdir Rossetto', 'Conselheiro(a) Tutelar', 'Conselho Tutelar', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Situação de risco no ambiente familiar constatada pelo Conselho Tutelar.', '5001003-75.2023.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2009-02-22', 14, 'Branca', 'Evangélica', 'EEEM Padre João Batista', 'Juliana Weber (irmã)',
        'Chegou com pertences pessoais completos.', TRUE, TRUE, FALSE,
        'Contato quinzenal supervisionado com a irmã, maior de idade.', 54.6, 1.64,
        'Boas condições físicas; sintomas ansiosos relatados na entrada.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Livro A-112, folha 45, termo 22871"},"rg":{"entregue":true,"observacao":"6098765432 SSP/RS"},"cpf":{"entregue":true,"observacao":"437.651.014-94"},"cartao_sus":{"entregue":true,"observacao":"700504812345678"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":true,"observacao":"Celular pessoal, entregue à guarda da instituição"}}',
        3, 2),
    (4, '2025-08-21', '14:30', 'Patrícia Lunardi', 'Assistente Social', 'CRAS', 'Douglas Reginatto Alves', 'Assistente Social',
        'Negligência nos cuidados básicos de saúde e higiene.', '5001004-33.2025.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2016-07-30', 9, 'Parda', 'Não sabe informar', 'EMEF Jardim do Sol', 'Marcia Sartori (genitora)',
        'Chegou apenas com a roupa do corpo.', FALSE, FALSE, TRUE,
        'Visitas mensais supervisionadas da genitora.', 29.4, 1.33,
        'Quadro respiratório compensado; higiene bucal deficitária na entrada.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Matrícula 0975 0101 55 2016 1 00112 087 0034561 22"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":true,"observacao":"033.463.188-26"},"cartao_sus":{"entregue":false,"observacao":null},"cartao_vacina":{"entregue":true,"observacao":"Incompleto; regularização pendente"},"bolsa_familia":{"entregue":true,"observacao":"12345678919"},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        4, 3),
    (5, '2025-09-02', '09:20', 'Leandro Bianchi', 'Oficial de Justiça', 'Juizado', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Entrega voluntária para adoção, formalizada perante a Vara da Infância e Juventude.', '5001005-17.2025.8.21.0018', 'Apto à adoção',
        '2025-05-10', 0, 'Branca', 'Não sabe informar', NULL, 'Equipe técnica da maternidade',
        'Chegou com enxoval fornecido pela maternidade.', FALSE, FALSE, FALSE,
        'Sem contatos com a família de origem, conforme decisão judicial.', 6.9, 0.64,
        'Bebê saudável, com peso e estatura adequados à idade.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Registro no Cartório de Registro Civil de Erechim"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":false,"observacao":null},"cartao_sus":{"entregue":false,"observacao":null},"cartao_vacina":{"entregue":true,"observacao":"Cartão emitido pela maternidade"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        5, 2),
    (6, '2024-02-19', '19:50', 'Rosana Pereira Dalla Costa', 'Conselheiro(a) Tutelar', 'Conselho Tutelar', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Situação de risco pessoal e social após o falecimento do responsável legal.', '5001006-58.2024.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2011-12-01', 12, 'Preta', 'Católica', 'EEEF Vila Rica', 'Claudio Fontana (tio paterno)',
        'Chegou com pertences pessoais e documentos.', FALSE, FALSE, FALSE,
        'Contato semanal com o tio paterno, residente em Passo Fundo.', 47.9, 1.58,
        'Boas condições físicas; processo de luto em acompanhamento psicológico.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Livro A-98, folha 210, termo 19544"},"rg":{"entregue":true,"observacao":"7012345678 SSP/RS"},"cpf":{"entregue":true,"observacao":"082.670.862-50"},"cartao_sus":{"entregue":true,"observacao":"898004567891234"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        6, 2),
    (7, '2026-01-15', '11:10', 'Jaqueline Tomazzoni', 'Assistente Social', 'CRAS', 'Douglas Reginatto Alves', 'Assistente Social',
        'Negligência familiar com exposição a situação de risco.', '5001007-91.2026.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2014-08-25', 11, 'Parda', 'Não sabe informar', 'EMEF Nossa Senhora Aparecida', 'Simara Moraes (genitora)',
        'Chegou com mochila contendo pertences pessoais.', FALSE, TRUE, FALSE,
        'Contato telefônico quinzenal supervisionado com a genitora.', 38.5, 1.47,
        'Boas condições gerais; queixas de cefaleia investigadas, sem alterações.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Matrícula 0975 0101 55 2014 1 00201 044 0051234 89"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":true,"observacao":"304.856.260-55"},"cartao_sus":{"entregue":false,"observacao":null},"cartao_vacina":{"entregue":false,"observacao":"Retido pela mãe"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        7, 3),
    (8, '2024-11-08', '15:35', 'Valdir Rossetto', 'Conselheiro(a) Tutelar', 'Conselho Tutelar', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Negligência familiar associada a vulnerabilidade socioeconômica.', '5001008-87.2024.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2019-03-14', 5, 'Branca', 'Católica', 'EMEF Vila Nova', 'Andreia Dallabrida (genitora)',
        'Chegou com roupas próprias e um brinquedo de estimação.', FALSE, FALSE, FALSE,
        'Visitas semanais da genitora durante todo o acolhimento.', 21.6, 1.18,
        'Boas condições gerais na entrada.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Matrícula 0975 0101 55 2019 1 00077 310 0067788 10"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":true,"observacao":"255.527.101-50"},"cartao_sus":{"entregue":true,"observacao":"700901234567812"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":true,"observacao":"20987654321"},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        8, 2),
    (9, '2025-01-27', '13:00', 'Leandro Bianchi', 'Oficial de Justiça', 'Juizado', 'Douglas Reginatto Alves', 'Assistente Social',
        'Destituição do poder familiar deferida em processo anterior ao acolhimento.', '5001009-86.2025.8.21.0018', 'Destituído do poder familiar',
        '2021-06-19', 3, 'Parda', 'Não sabe informar', 'EMEI Girassol', 'Serviço de acolhimento de origem',
        'Chegou com pertences pessoais fornecidos pelo serviço de acolhimento de origem.', FALSE, FALSE, FALSE,
        'Sem contatos com a família de origem, conforme decisão judicial.', 17.3, 1.02,
        'Boas condições gerais; adaptação rápida à rotina institucional.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Matrícula 0975 0101 55 2021 1 00144 201 0089911 03"},"rg":{"entregue":false,"observacao":null},"cpf":{"entregue":true,"observacao":"745.207.260-00"},"cartao_sus":{"entregue":true,"observacao":"898007654321098"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":false,"observacao":null},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":false,"observacao":null}}',
        9, 3),
    (10, '2026-04-05', '17:45', 'Leandro Bianchi', 'Oficial de Justiça', 'Juizado', 'Tatiane Follmann Ourique', 'Assistente Social',
        'Reingresso após insucesso da reintegração familiar anterior.', '5001010-90.2026.8.21.0018', 'Medida protetiva de acolhimento institucional',
        '2008-10-03', 17, 'Branca', 'Sem religião', 'EEEM Padre João Batista', 'Rosane Bortolini (genitora)',
        'Chegou com pertences pessoais e documentação completa.', TRUE, FALSE, TRUE,
        'Contato mensal supervisionado com a genitora.', 62.1, 1.73,
        'Boas condições físicas; resistência inicial ao retorno à instituição.',
        '{"certidao_nascimento":{"entregue":true,"observacao":"Livro A-87, folha 133, termo 17302"},"rg":{"entregue":true,"observacao":"5087654321 SSP/RS"},"cpf":{"entregue":true,"observacao":"192.584.257-66"},"cartao_sus":{"entregue":true,"observacao":"700012345678901"},"cartao_vacina":{"entregue":true,"observacao":"Completo"},"bolsa_familia":{"entregue":false,"observacao":null},"ctps":{"entregue":true,"observacao":"CTPS digital"},"titulo_eleitor":{"entregue":false,"observacao":null},"certidao_casamento":{"entregue":false,"observacao":null},"outros":{"entregue":true,"observacao":"E-mail pessoal e celular, entregues à guarda da instituição"}}',
        10, 2);

-- ---------------------------------------------------------------------
-- HistoricoSaude (10) — pediatra_id aponta para os médicos, hoje inativos.
-- ---------------------------------------------------------------------
INSERT INTO "HistoricoSaude" ("id", "tipoSanguineo", "alergiasConhecidas", "condicoesMedicasCronicas", "registroVacinas", "acolhido_id", "pediatra_id") VALUES
    (1, 'O+', 'Nenhuma alergia relatada', 'Rinite alérgica sazonal, em acompanhamento', 'Calendário PNI completo; reforço dT aplicado em 03/2025', 1, 6),
    (2, 'A+', 'Alergia a amoxicilina registrada em atendimento anterior', 'Nenhuma condição crônica identificada', 'Calendário PNI completo após regularização em 04/2025', 2, 6),
    (3, 'B+', 'Alergia a frutos do mar', 'Nenhuma condição crônica identificada', 'Calendário PNI completo; HPV segunda dose em 09/2024', 3, 6),
    (4, 'O-', 'Nenhuma alergia relatada', 'Asma leve intermitente, broncodilatador conforme necessidade', 'Calendário PNI regularizado em 09/2025', 4, 7),
    (5, 'A-', 'Nenhuma alergia relatada', 'Nenhuma condição crônica identificada', 'Calendário PNI em dia para a faixa etária', 5, 7),
    (6, 'AB+', 'Nenhuma alergia relatada', 'Nenhuma condição crônica identificada', 'Calendário PNI completo', 6, 6),
    (7, 'O+', 'Alergia a poeira doméstica', 'Nenhuma condição crônica identificada', 'Calendário PNI completo; HPV primeira dose em 02/2026', 7, 7),
    (8, 'B-', 'Nenhuma alergia relatada', 'Nenhuma condição crônica identificada', 'Calendário PNI completo', 8, 6),
    (9, 'A+', 'Nenhuma alergia relatada', 'Nenhuma condição crônica identificada', 'Calendário PNI completo', 9, 7),
    (10, 'O+', 'Nenhuma alergia relatada', 'Nenhuma condição crônica identificada', 'Calendário PNI completo; reforço dT em 04/2026', 10, 7);

-- ---------------------------------------------------------------------
-- HistoricoEscolar (9) — a acolhida 5 é bebê e não tem.
-- ---------------------------------------------------------------------
INSERT INTO "HistoricoEscolar" ("id", "anoLetivoAtual", "escolaAtual", "desempenhoGeral", "situacaoMatricula", "acolhido_id") VALUES
    (1, 7, 'EMEF Nossa Senhora Aparecida', 'Desempenho regular; defasagem em matemática trabalhada com reforço', 'Matriculado e frequente', 1),
    (2, 2, 'EMEF Vila Nova', 'Em processo de alfabetização, com evolução consistente', 'Matriculada e frequente', 2),
    (3, 2, 'EEEM Padre João Batista', 'Bom desempenho; cursa técnico integrado', 'Matriculada e frequente', 3),
    (4, 4, 'EMEF Jardim do Sol', 'Desempenho regular, com evolução após rotina de estudos', 'Matriculado e frequente', 4),
    (5, 9, 'EEEF Vila Rica', 'Bom desempenho, com destaque em ciências', 'Matriculado e frequente', 6),
    (6, 6, 'EMEF Nossa Senhora Aparecida', 'Desempenho regular; adaptação escolar concluída', 'Matriculada e frequente', 7),
    (7, 2, 'EMEF Vila Nova', 'Desempenho adequado à faixa etária', 'Matriculado e frequente', 8),
    (8, 1, 'EMEI Girassol', 'Frequência integral na educação infantil', 'Matriculada e frequente', 9),
    (9, 3, 'EEEM Padre João Batista', 'Desempenho regular; participa de programa de aprendizagem', 'Matriculado e frequente', 10);

-- ---------------------------------------------------------------------
-- Anamnese (10)
-- ---------------------------------------------------------------------
INSERT INTO "Anamnese" ("id", "dataEntrevista", "historicoFamiliar", "desenvolvimentoInfantil", "acolhido_id", "psicologo_id") VALUES
    (1, '2024-09-17', 'Família nuclear com histórico de vulnerabilidade socioeconômica; genitora em acompanhamento pelo CREAS', 'Marcos do desenvolvimento dentro do esperado; alfabetizado na idade adequada', 1, 4),
    (2, '2025-03-08', 'Sem informações sobre a família extensa; buscas em andamento pelo serviço social', 'Atraso leve de linguagem expressiva; encaminhada à fonoaudiologia pela rede municipal', 2, 4),
    (3, '2023-06-19', 'Rompimento de vínculo com os genitores; vínculo preservado com a irmã', 'Desenvolvimento típico; boa capacidade de verbalização', 3, 5),
    (4, '2025-08-26', 'Genitora em tratamento de saúde; família extensa residente no município', 'Desenvolvimento típico; boa interação com pares', 4, 5),
    (5, '2025-09-07', 'Entrega voluntária; genitora acompanhada pela equipe técnica da Vara', 'Marcos motores dentro do esperado para a faixa etária', 5, 4),
    (6, '2024-02-24', 'Família extensa disponível; estudo social do tio paterno em andamento', 'Desenvolvimento típico; boa autonomia nas atividades diárias', 6, 5),
    (7, '2026-01-20', 'Genitora em acompanhamento pelo CREAS; genitor sem contato', 'Desenvolvimento típico; timidez acentuada no período inicial', 7, 4),
    (8, '2024-11-13', 'Genitora aderiu integralmente ao plano de acompanhamento do CREAS', 'Desenvolvimento típico; vínculo materno preservado', 8, 5),
    (9, '2025-02-01', 'Sem vínculos familiares ativos; habilitada à adoção desde o ingresso', 'Desenvolvimento típico; linguagem adequada à faixa etária', 9, 4),
    (10, '2026-04-10', 'Reintegração anterior não sustentada; família extensa sem condições de guarda', 'Desenvolvimento típico; autonomia compatível com a idade', 10, 5);

-- ---------------------------------------------------------------------
-- EvolucaoAcolhido (26)
-- ---------------------------------------------------------------------
INSERT INTO "EvolucaoAcolhido" ("id", "dataRegistro", "parecerProfissional", "areaResponsavel", "acolhido_id", "profissional_id") VALUES
    (1, '2024-10-12', 'Adaptação à rotina institucional concluída. A avó materna compareceu a duas visitas no período.', 'SERVICO_SOCIAL', 1, 2),
    (2, '2025-01-10', 'Redução do retraimento social observada em grupo. Mantém-se o atendimento quinzenal.', 'PSICOLOGIA', 1, 4),
    (3, '2025-10-17', 'O reforço escolar em matemática surtiu efeito; notas recuperadas no terceiro trimestre.', 'PEDAGOGIA', 1, 2),
    (4, '2025-04-17', 'Ganho ponderal de 2,1 kg desde o ingresso. Quadro nutricional em recuperação.', 'SAUDE', 2, 6),
    (5, '2025-06-01', 'Encaminhamento à fonoaudiologia efetivado. Ampliação do vocabulário expressivo.', 'PSICOLOGIA', 2, 4),
    (6, '2025-12-28', 'Buscas por família extensa sem resultado. Sugerida habilitação para família substituta.', 'SERVICO_SOCIAL', 2, 3),
    (7, '2023-08-13', 'Sintomas ansiosos em redução. A adolescente demonstra boa adesão ao atendimento.', 'PSICOLOGIA', 3, 5),
    (8, '2024-10-26', 'Visitas da irmã mantidas com regularidade. Vínculo fraterno preservado.', 'SERVICO_SOCIAL', 3, 2),
    (9, '2025-11-30', 'Ingresso em curso técnico integrado ao ensino médio. Boa adaptação.', 'PEDAGOGIA', 3, 2),
    (10, '2025-09-15', 'Crise asmática leve manejada na instituição. Plano de ação respiratório atualizado.', 'SAUDE', 4, 7),
    (11, '2026-02-17', 'A genitora mantém as visitas mensais e a adesão ao tratamento de saúde.', 'SERVICO_SOCIAL', 4, 3),
    (12, '2025-09-22', 'Puericultura em dia. Ganho de peso e estatura adequados à faixa etária.', 'SAUDE', 5, 7),
    (13, '2026-01-30', 'Pretendentes habilitados iniciaram o período de aproximação supervisionada.', 'SERVICO_SOCIAL', 5, 2),
    (14, '2024-03-30', 'Processo de luto em elaboração. O adolescente verbaliza com crescente abertura.', 'PSICOLOGIA', 6, 5),
    (15, '2024-12-15', 'Estudo social do tio paterno concluído, com parecer favorável à guarda.', 'SERVICO_SOCIAL', 6, 2),
    (16, '2026-02-14', 'Timidez inicial em redução. Boa integração com o grupo de convivência.', 'PSICOLOGIA', 7, 4),
    (17, '2026-05-15', 'Transferência escolar efetivada sem prejuízo de conteúdo.', 'PEDAGOGIA', 7, 3),
    (18, '2025-01-07', 'A genitora cumpriu integralmente as metas do PIA no primeiro semestre.', 'SERVICO_SOCIAL', 8, 2),
    (19, '2025-09-04', 'Vínculo materno preservado e fortalecido. Favorável à reintegração.', 'PSICOLOGIA', 8, 5),
    (20, '2026-02-16', 'Reintegração familiar efetivada. Acompanhamento pós-desligamento por seis meses.', 'SERVICO_SOCIAL', 8, 2),
    (21, '2025-04-27', 'Aproximação com pretendentes habilitados iniciada conforme cronograma judicial.', 'SERVICO_SOCIAL', 9, 3),
    (22, '2026-02-11', 'Vínculo com a família substituta consolidado. Parecer favorável à adoção.', 'PSICOLOGIA', 9, 4),
    (23, '2026-06-10', 'Adoção deferida. Encerramento do acolhimento e início do acompanhamento pós-adotivo.', 'SERVICO_SOCIAL', 9, 3),
    (24, '2026-04-20', 'Resistência inicial ao reacolhimento. Vínculo terapêutico em construção.', 'PSICOLOGIA', 10, 5),
    (25, '2026-07-04', 'Rematrícula efetivada no terceiro ano do ensino médio, sem perda do ano letivo.', 'PEDAGOGIA', 10, 2),
    (26, '2026-07-24', 'Inserção em programa de aprendizagem profissional encaminhada.', 'SERVICO_SOCIAL', 10, 2);

-- ---------------------------------------------------------------------
-- AcompanhamentoPsicologico (20) — sessões semanais, sob sigilo
-- profissional. Modalidade conforme AcompanhamentoPsicologico::MODALIDADES.
-- ---------------------------------------------------------------------
INSERT INTO "AcompanhamentoPsicologico" ("id", "dataSessao", "horario", "modalidade", "tema", "relato", "encaminhamentos", "acolhido_id", "psicologo_id") VALUES
    (1, '2026-10-06', '14:00', 'Individual', 'Vínculos familiares', 'Miguel relatou expectativa pela próxima visita da avó materna. Trabalhada a diferença entre o desejo de retorno e as condições atuais da família. Mostrou-se mais falante que nas sessões anteriores.', NULL, 1, 4),
    (2, '2026-10-13', '14:00', 'Individual', 'Desempenho e rotina escolar', 'Sessão centrada na frustração com a prova de matemática. Identificadas estratégias que já funcionaram no reforço. Postura colaborativa durante todo o atendimento.', 'Alinhar com a equipe pedagógica a continuidade do reforço.', 1, 4),
    (3, '2026-10-20', '14:00', 'Com a família', 'Vínculos familiares', 'Sessão conjunta com a avó materna. Vínculo afetivo evidente; a avó expressou preocupação com as próprias limitações de saúde. Miguel acolheu a fala sem desorganização.', 'Compartilhar com o serviço social a avaliação sobre a capacidade de cuidado da avó.', 1, 4),
    (4, '2026-10-07', '09:30', 'Individual', 'Adaptação à rotina institucional', 'Sofia participou por meio de desenho livre. Representou a casa e as cuidadoras de referência. Linguagem expressiva em evolução desde o início da fonoaudiologia.', NULL, 2, 4),
    (5, '2026-10-14', '09:30', 'Individual', 'Preparação para adoção', 'Introduzida, de forma lúdica, a possibilidade de uma nova família. Sofia fez perguntas sobre "morar em outra casa" e manteve-se tranquila.', 'Manter o tema nas próximas sessões, em ritmo definido pela criança.', 2, 4),
    (6, '2026-10-08', '16:00', 'Individual', 'Manejo de ansiedade', 'Ana Clara relatou ansiedade com a conclusão do ensino médio e a saída da instituição aos 18 anos. Trabalhadas técnicas de respiração e a organização de um plano de transição.', 'Articular com o serviço social o plano de desligamento por maioridade.', 3, 5),
    (7, '2026-10-15', '16:00', 'Individual', 'Preparação para a autonomia', 'Sessão dedicada a metas de curto prazo: estágio no curso técnico e abertura de conta bancária. Adolescente demonstra iniciativa e boa capacidade de planejamento.', NULL, 3, 5),
    (8, '2026-10-22', '16:00', 'Individual', 'Manejo de ansiedade', 'Redução dos episódios de insônia relatados. Mantém o uso das técnicas trabalhadas. Vínculo com a irmã segue como principal fator de proteção.', NULL, 3, 5),
    (9, '2026-10-09', '10:00', 'Em grupo', 'Comportamento e convivência', 'Grupo com quatro acolhidos sobre a divisão de tarefas da casa. Pedro participou ativamente e mediou um conflito entre colegas mais novos.', NULL, 4, 5),
    (10, '2026-10-16', '10:00', 'Individual', 'Vínculos familiares', 'Pedro falou sobre as visitas da mãe e o desejo de voltar para casa. Expectativa realista quanto ao tratamento de saúde da genitora.', 'Sugerir ao serviço social a ampliação gradual das visitas.', 4, 5),
    (11, '2026-10-05', '15:00', 'Individual', 'Elaboração de luto', 'Gabriel retomou lembranças do responsável falecido ao se aproximar a data do aniversário dele. Choro contido, seguido de relato organizado. Processo de luto em curso esperado.', NULL, 6, 5),
    (12, '2026-10-12', '15:00', 'Individual', 'Vínculos familiares', 'Expectativa com a transferência de guarda para o tio paterno. Gabriel expressou receio de mudar de escola e de cidade.', 'Planejar com o serviço social visitas de aproximação a Passo Fundo.', 6, 5),
    (13, '2026-10-19', '15:00', 'Com a família', 'Preparação para reintegração familiar', 'Sessão com o tio paterno por videochamada. Combinadas as rotinas da primeira semana na nova casa. Gabriel mostrou-se mais seguro ao final.', NULL, 6, 5),
    (14, '2026-10-06', '11:00', 'Individual', 'Adaptação à rotina institucional', 'Isabela manteve-se mais retraída no início, mas relatou ter feito amizade na escola nova. Timidez em redução em relação ao ingresso.', NULL, 7, 4),
    (15, '2026-10-13', '11:00', 'Individual', 'Vínculos familiares', 'Relato ambivalente sobre os contatos telefônicos com a mãe. Trabalhada a expressão de sentimentos sem culpa.', 'Observar a reação de Isabela após os próximos contatos.', 7, 4),
    (16, '2026-10-20', '11:00', 'Em grupo', 'Comportamento e convivência', 'Grupo de meninas sobre convivência no quarto compartilhado. Isabela propôs combinados e foi acolhida pelas colegas.', NULL, 7, 4),
    (17, '2026-10-07', '17:00', 'Individual', 'Adaptação à rotina institucional', 'Rafael segue resistente ao reacolhimento, mas compareceu à sessão no horário. Falou sobre o curso de aprendizagem e sobre a vontade de trabalhar.', NULL, 10, 5),
    (18, '2026-10-14', '17:00', 'Individual', 'Preparação para a autonomia', 'Sessão sobre a proximidade dos 18 anos e as opções de moradia. Rafael demonstrou interesse em república estudantil assistida.', 'Encaminhar ao serviço social a pesquisa de vagas em república.', 10, 5),
    (19, '2025-12-02', '14:30', 'Individual', 'Preparação para reintegração familiar', 'Nicolas desenhou a casa da mãe e falou com alegria sobre o retorno. Vínculo materno preservado e fortalecido.', NULL, 8, 5),
    (20, '2026-05-19', '10:30', 'Individual', 'Preparação para adoção', 'Helena chamou os pretendentes de "mãe" e "pai" espontaneamente durante o brincar. Vínculo com a família substituta consolidado.', 'Parecer favorável à adoção, a compor o relatório da equipe técnica.', 9, 4);

-- ---------------------------------------------------------------------
-- VisitaDomiciliar (8)
-- ---------------------------------------------------------------------
INSERT INTO "VisitaDomiciliar" ("id", "idAcolhido", "familiarEntrevistado", "endereco", "objetivoVisita", "dataVisita", "profissionais", "horario", "anotacoes", "assistente_social_id") VALUES
    (1, 1, 'Avó materna — Ivone Antunes', 'Rua Sete de Setembro, 1240 — Koller, Erechim/RS', 'Avaliação de família extensa', '2025-03-31', 'Tatiane Follmann Ourique; Camila Zanatta Bordignon', '2025-03-31 14:30:00', 'Residência em boas condições de habitabilidade. A avó demonstra interesse na guarda, porém relata limitações de saúde.', 2),
    (2, 4, 'Genitora — Marcia Sartori', 'Rua Itália, 89 — Bela Vista, Erechim/RS', 'Avaliação para reintegração familiar', '2026-01-18', 'Douglas Reginatto Alves', '2026-01-18 09:00:00', 'A genitora mantém o tratamento em dia. Moradia adequada. Sugerida ampliação das visitas supervisionadas.', 3),
    (3, 5, 'Pretendentes habilitados — casal Kunzler', 'Rua Dom Pedro II, 470 — Centro, Erechim/RS', 'Avaliação do novo lar no período de aproximação', '2026-02-09', 'Tatiane Follmann Ourique', '2026-02-09 10:15:00', 'Novo lar considerado apto. Ambiente preparado para receber a criança.', 2),
    (4, 6, 'Tio paterno — Claudio Fontana', 'Av. Brasil, 2150 — São Cristóvão, Passo Fundo/RS', 'Avaliação de família extensa', '2024-11-25', 'Tatiane Follmann Ourique', '2024-11-25 15:00:00', 'Condições materiais e vínculo afetivo favoráveis. Parecer favorável à transferência de guarda.', 2),
    (5, 8, 'Genitora — Andreia Dallabrida', 'Rua Pedro Álvares Cabral, 356 — Progresso, Erechim/RS', 'Avaliação para reintegração familiar', '2025-07-06', 'Tatiane Follmann Ourique; Eduardo Perondi Lazzarotto', '2025-07-06 08:45:00', 'Moradia regularizada e inserção em programa de transferência de renda confirmada. Parecer favorável.', 2),
    (6, 8, 'Genitora — Andreia Dallabrida', 'Rua Pedro Álvares Cabral, 356 — Progresso, Erechim/RS', 'Acompanhamento pós-reintegração', '2026-03-03', 'Tatiane Follmann Ourique', '2026-03-03 16:00:00', 'Criança adaptada ao ambiente familiar. Frequência escolar mantida. Sem intercorrências.', 2),
    (7, 9, 'Família substituta — casal Marchiori', 'Rua das Hortênsias, 88 — Atlântico, Erechim/RS', 'Acompanhamento do estágio de convivência', '2026-01-12', 'Douglas Reginatto Alves; Camila Zanatta Bordignon', '2026-01-12 14:00:00', 'Estágio de convivência transcorrendo sem intercorrências. Vínculo afetivo evidente.', 3),
    (8, 10, 'Genitora — Rosane Bortolini', 'Rua Marechal Floriano, 615 — Três Vendas, Erechim/RS', 'Avaliação para reintegração familiar', '2026-06-04', 'Douglas Reginatto Alves', '2026-06-04 11:00:00', 'Condições de moradia inalteradas. Mantida a medida protetiva de acolhimento institucional.', 3);

-- ---------------------------------------------------------------------
-- Responsavel (13)
-- ---------------------------------------------------------------------
INSERT INTO "Responsavel" ("id", "nomeCompleto", "endereco", "telefone", "acolhido_id", "tipo_responsavel", "grauParentesco", "numeroProcessoAdocao", "statusProcesso") VALUES
    (1, 'Ivone Antunes da Rosa', 'Rua Sete de Setembro, 1240 — Koller, Erechim/RS', '(54) 99814-2207', 1, 'FAMILIAR', 'Avó materna', NULL, NULL),
    (2, 'Cleusa Antunes da Rosa', 'Rua Sete de Setembro, 1240 — Koller, Erechim/RS', '(54) 99730-5518', 1, 'FAMILIAR', 'Mãe', NULL, NULL),
    (3, 'Não identificado', NULL, NULL, 2, 'FAMILIAR', 'Não identificado', NULL, 'Busca de família extensa sem resultado'),
    (4, 'Juliana Weber', 'Rua Aratiba, 92 — Frinape, Erechim/RS', '(54) 99688-1042', 3, 'FAMILIAR', 'Irmã', NULL, NULL),
    (5, 'Marcia Sartori', 'Rua Itália, 89 — Bela Vista, Erechim/RS', '(54) 99903-7761', 4, 'FAMILIAR', 'Mãe', NULL, NULL),
    (6, 'Fernando Kunzler', 'Rua Dom Pedro II, 470 — Centro, Erechim/RS', '(54) 99125-6688', 5, 'PRETENDENTE_ADOCAO', 'Pretendente habilitado', '0001452-33.2025.8.21.0018', 'EM_APROXIMACAO'),
    (7, 'Priscila Kunzler', 'Rua Dom Pedro II, 470 — Centro, Erechim/RS', '(54) 99125-6689', 5, 'PRETENDENTE_ADOCAO', 'Pretendente habilitada', '0001452-33.2025.8.21.0018', 'EM_APROXIMACAO'),
    (8, 'Claudio Fontana', 'Av. Brasil, 2150 — São Cristóvão, Passo Fundo/RS', '(54) 99441-3390', 6, 'FAMILIAR', 'Tio paterno', NULL, NULL),
    (9, 'Simara Moraes', 'Rua Marechal Deodoro, 1103 — Espírito Santo, Erechim/RS', '(54) 99277-4415', 7, 'FAMILIAR', 'Mãe', NULL, NULL),
    (10, 'Andreia Dallabrida', 'Rua Pedro Álvares Cabral, 356 — Progresso, Erechim/RS', '(54) 99854-2073', 8, 'FAMILIAR', 'Mãe', NULL, NULL),
    (11, 'Marcos Marchiori', 'Rua das Hortênsias, 88 — Atlântico, Erechim/RS', '(54) 99366-8821', 9, 'PRETENDENTE_ADOCAO', 'Pai adotivo', '0000987-14.2025.8.21.0018', 'DEFERIDO'),
    (12, 'Luciane Cunha Marchiori', 'Rua das Hortênsias, 88 — Atlântico, Erechim/RS', '(54) 99366-8822', 9, 'PRETENDENTE_ADOCAO', 'Mãe adotiva', '0000987-14.2025.8.21.0018', 'DEFERIDO'),
    (13, 'Rosane Bortolini', 'Rua Marechal Floriano, 615 — Três Vendas, Erechim/RS', '(54) 99518-9034', 10, 'FAMILIAR', 'Mãe', NULL, NULL);

-- ---------------------------------------------------------------------
-- PlanoIndividualAtendimento (10)
-- ---------------------------------------------------------------------
INSERT INTO "PlanoIndividualAtendimento" ("id", "dataCriacao", "metasReintegracao", "previsaoMeses", "status", "acolhido_id") VALUES
    (1, '2024-09-24', 'Reinserção escolar plena e fortalecimento do vínculo com a avó materna', 18, 'EM_EXECUCAO', 1),
    (2, '2025-03-15', 'Localização de família extensa e habilitação para colocação em família substituta', 24, 'EM_EXECUCAO', 2),
    (3, '2023-06-26', 'Preparação para a autonomia e conclusão do ensino médio', 24, 'EM_EXECUCAO', 3),
    (4, '2025-09-02', 'Reintegração familiar condicionada à adesão da genitora ao tratamento de saúde', 12, 'EM_EXECUCAO', 4),
    (5, '2025-09-14', 'Colocação em família substituta com acompanhamento pós-adotivo', 6, 'EM_EXECUCAO', 5),
    (6, '2024-03-02', 'Estudo social da família extensa para transferência de guarda ao tio paterno', 12, 'EM_EXECUCAO', 6),
    (7, '2026-01-27', 'Fortalecimento do vínculo materno e superação das condições que geraram o acolhimento', 18, 'EM_EXECUCAO', 7),
    (8, '2024-11-20', 'Reintegração familiar concluída com acompanhamento pós-desligamento', 15, 'CONCLUIDO', 8),
    (9, '2025-02-08', 'Adoção concluída; acompanhamento pós-adotivo pela equipe técnica', 12, 'CONCLUIDO', 9),
    (10, '2026-04-17', 'Preparação para a autonomia e inserção em programa de aprendizagem profissional', 20, 'EM_EXECUCAO', 10);

-- ---------------------------------------------------------------------
-- Egresso (2) — motivo de saída conforme Egresso::MOTIVOS_SAIDA.
-- ---------------------------------------------------------------------
INSERT INTO "Egresso" ("id", "dataEgresso", "motivoSaida", "numeroOficialJudicial", "tempoPermanenciaDias", "acolhido_id") VALUES
    (1, '2026-02-20', 'Reintegração à família de origem', 'Ofício 401/2026 — VIJ Erechim', 469, 8),
    (2, '2026-06-10', 'Adoção', 'Ofício 402/2026 — VIJ Erechim', 499, 9);

-- ---------------------------------------------------------------------
-- FichaDocumentosEgresso (2) — mesmo JSON que o EgressoController grava.
-- ---------------------------------------------------------------------
INSERT INTO "FichaDocumentosEgresso" ("id", "dataArquivamento", "dataLimiteDocumentos", "listaDocumentosAnexos", "statusDocs", "egresso_id", "coordenador_id") VALUES
    (1, '2026-02-23', '2046-02-23', '{"documentos":{"doc_certidao":"1","doc_rg_cpf":"1","doc_sus":"1","doc_vacina":"1","outros_declaracoes":"1","outros_texto_livre":"Boletim escolar do último trimestre"},"responsavel_preenchimento":"Tatiane Follmann Ourique","responsavel_egresso":"Andreia Dallabrida","responsavel_telefone":"(54) 99854-2073"}', 'RECEBIDO', 1, 1),
    (2, '2026-06-13', '2046-06-13', '{"documentos":{"doc_certidao":"1","doc_rg_cpf":"1","doc_sus":"1","doc_vacina":"1","doc_laudos":"1"},"responsavel_preenchimento":"Douglas Reginatto Alves","responsavel_egresso":"Marcos Marchiori","responsavel_telefone":"(54) 99366-8821"}', 'RECEBIDO', 2, 1);

-- ---------------------------------------------------------------------
-- AssinaturaDigital (10)
-- ---------------------------------------------------------------------
INSERT INTO "AssinaturaDigital" ("id", "dataHoraAssinatura", "hashValida", "statusAssinatura", "ficha_acolhimento_id", "usuario_id") VALUES
    (1, '2024-09-13 16:47:00', '0d6bf59f3c838d94cc51dbf4c50dfcf3b71944ea45283cf1c14d70d985c995c4', TRUE, 1, 2),
    (2, '2025-03-04 12:32:00', 'c9258748d86f0e331ead698ce647773d6cff716a35cff8a2da02f15a5c2206e4', TRUE, 2, 3),
    (3, '2023-06-15 15:10:00', '33c38064a2e6fc14990948c8214114b6537fb99ac5e927b83a3ccab40ef4a698', TRUE, 3, 2),
    (4, '2025-08-22 09:42:00', 'e6d4140f0a6085b4cfe0ef1001c01840b262ad9085173c446379766a33055681', TRUE, 4, 3),
    (5, '2025-09-03 09:10:00', '00c85ca5e54e1355bfa0c741a0ddd01842bc302c4505dd07c9868fdf1f7eb95e', TRUE, 5, 2),
    (6, '2024-02-20 15:32:00', '430bccb534f1ebb5911eab550a65db02fc6d9fdcdccb4297e2452590958cdaf9', TRUE, 6, 2),
    (7, '2026-01-16 08:18:00', '2a29d5d34c400336f31d638edf2afb0aa3e18ce57352867563e3b2cc22e99441', TRUE, 7, 3),
    (8, '2024-11-09 12:37:00', 'fa3c3f8b7e7ec59c591e13df6c2d5633f0d663861dfb77b46be37c12b1c9843b', TRUE, 8, 2),
    (9, '2025-01-28 11:56:00', '3c7416063eefcdf929905457dbafd055f0367b165afce69c6b866622b9ad530c', TRUE, 9, 3),
    (10, '2026-04-06 08:47:00', 'a552add98532c9f7b2740ce7f476735ad7caa2357d22a67d46c4436bdf13aa8d', TRUE, 10, 2);

COMMIT;

-- ---------------------------------------------------------------------
-- Ressincroniza as sequences: os ids acima são explícitos, e sem isto o
-- primeiro INSERT feito pela aplicação colidiria com eles.
-- ---------------------------------------------------------------------
DO $$
DECLARE
    t   text;
    seq text;
    m   bigint;
BEGIN
    FOREACH t IN ARRAY ARRAY['"Usuario"', '"Acolhido"', '"FichaAcolhimento"', '"HistoricoSaude"', '"HistoricoEscolar"', '"Anamnese"', '"EvolucaoAcolhido"', '"AcompanhamentoPsicologico"', '"VisitaDomiciliar"', '"Responsavel"', '"PlanoIndividualAtendimento"', '"Egresso"', '"FichaDocumentosEgresso"', '"AssinaturaDigital"']
    LOOP
        seq := pg_get_serial_sequence(t, 'id');
        IF seq IS NOT NULL THEN
            EXECUTE format('SELECT coalesce(max(id), 0) FROM %s', t) INTO m;
            PERFORM setval(seq, GREATEST(m, 1), true);
        END IF;
    END LOOP;
END $$;
