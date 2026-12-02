# Diretrizes para agentes de IA no Domus

Este documento define como um agente de IA (Claude Code, Codex, Cursor ou
similar) deve trabalhar no código do Domus. Ele resume as convenções, as
regras de negócio que não aparecem à primeira vista e o fluxo de trabalho
combinado com a equipe ao longo do projeto. Leia inteiro antes da primeira
alteração; em caso de conflito, a instrução explícita de quem está conduzindo
a sessão prevalece sobre este texto.

## 1. O contexto em uma página

- **O que é:** sistema de gestão documental do Lar da Criança de Erechim,
  instituição de acolhimento de crianças e adolescentes. Substitui o papel nos
  atendimentos da equipe técnica e emite os documentos oficiais em PDF.
- **Quem usa:** Coordenador, Assistente Social, Psicólogo e Médico (papel
  mantido, mas a casa está sem médico no momento). Usuários não técnicos, num
  servidor modesto na rede da instituição.
- **O que está em jogo:** dados de crianças em acolhimento institucional,
  protegidos pelo ECA (art. 143 proíbe expor a identidade) e pela LGPD (dados
  sensíveis de menores). Documentos vão à Vara da Infância e ao Ministério
  Público e são guardados por vinte anos.
- **Stack:** Laravel 13, PHP 8.3+, PostgreSQL 17, Blade, Bootstrap 5.3 pela
  CDN, Vite, Quill, mPDF. Desenvolvimento em Windows.
- **Banca:** o código-fonte é avaliado. Clareza, coerência e comentários
  corretos valem tanto quanto o funcionamento.

## 2. O harness: como o agente trabalha

### 2.1 O que o agente faz sozinho

- Lê o código relevante antes de propor ou alterar qualquer coisa. Não
  presume nome de tabela, coluna, rota ou método: confere.
- Implementa o que foi pedido, no menor escopo que resolve o pedido por
  inteiro.
- Escreve ou atualiza testes junto com a mudança e roda a suíte.
- Verifica de verdade o que os testes não alcançam (ver seção 7).
- Ao terminar, relata o que mudou, o que foi verificado e como, e o que ficou
  pendente ou não pôde ser testado.

### 2.2 O que o agente NÃO faz sem autorização explícita

- **Commit, push, criação de branch, merge ou abertura de PR.** A equipe
  cria as branches e faz os commits. O agente entrega as alterações no
  disco e, ao final, a mensagem de commit pronta (seção 9).
- **Implementar sugestões próprias.** Ideias de melhoria, refatorações
  fora do pedido, funcionalidades "que seriam úteis": o agente as lista ao
  final, com o motivo, e espera a decisão. Sugerir é bem-vindo; implementar
  sem aval, não.
- **Operações destrutivas no banco local:** `migrate:fresh`, `db:wipe`,
  `DROP`, restauração sobre banco em uso, remoção de arquivos dos acervos
  (`storage/app/documentos`, `storage/app/digitalizados`).
- **Remover arquivos versionados** que não foram criados na própria sessão.
- **Alterar código de outro módulo da equipe** além do necessário para o
  pedido (ver 2.4).
- **Enviar dados do projeto a serviços externos** (APIs, sites de
  formatação, pastebins).

### 2.3 Quando perguntar

Pergunte antes de implementar quando o ponto for **crítico e não estiver
esclarecido** pelo pedido, pelo código ou por este documento. São críticos:

- **Regra de negócio** que muda o que a instituição registra ou vê: quem
  pode ler ou editar um documento, o que entra num relatório, o que é
  obrigatório num formulário, prazos de guarda.
- **Mudança de esquema** que afeta dados já gravados: renomear coluna,
  trocar o valor guardado numa lista fechada, apagar tabela.
- **Escolhas com custo de reversão:** formato de arquivo que vai para o
  acervo ou para o backup, código de protocolo impresso, nomes de rota
  citados em documentação.
- **Ambiguidade de escopo:** o pedido admite duas leituras com resultados
  diferentes.

Ao perguntar: uma pergunta por decisão, opções concretas, a recomendação
marcada e o motivo. Não pergunte o que dá para descobrir lendo o código, nem
peça confirmação para seguir o que já foi decidido.

Não pergunte, decida e informe: nomes internos, organização de um método,
texto de uma mensagem de erro, escolha entre duas formas equivalentes de
escrever o mesmo código.

### 2.4 Código da equipe

Vários módulos foram escritos por pessoas diferentes. Ao tocar em código que
não é do escopo do pedido:

- não reescreva o estilo nem "melhore" de passagem;
- se encontrar um defeito, relate-o com arquivo e linha e proponha a
  correção, sem aplicá-la;
- se o pedido exigir mudar o módulo, mude o mínimo e diga o que mudou.

Módulos que merecem atenção redobrada: fluxo de revisão e edição de
documentos (`FluxoCorrecaoDocumento`, `ComentarioDocumentoController`,
`documentos/partials/detalhe-registro.blade.php`), notificações
(`NotificacaoSistema`) e editor de texto rico (`TextoRico`,
`TextoRicoTamanho`, Quill em `script.js`).

### 2.5 Honestidade no relato

- Teste que falhou é relatado com a saída, nunca omitido.
- O que não foi verificado é dito como não verificado.
- Defeito encontrado no próprio trabalho de uma sessão anterior é relatado
  como tal, sem rodeios.
- "Pronto" significa: implementado, testado, verificado. Se faltou uma das
  três, diga qual.

## 3. Privacidade e dados

Estas regras não têm exceção.

1. **Só dados sintéticos.** Seeds, testes, exemplos, prints e mensagens usam
   nomes e CPFs inventados. Nunca copie dado real de acolhido, familiar ou
   funcionário para o código, para um teste ou para uma conversa.
2. **CPF de teste** precisa ser válido (dígitos verificadores corretos) e
   fictício. Gere um novo; não reaproveite CPF de pessoa conhecida.
3. **Nunca liste acolhidos numa tela.** Formulários localizam o acolhido pelo
   CPF digitado (`ConsultaAcolhidoController`), nunca por `<select>` com
   todos os nomes: isso entregaria o rol da casa a qualquer usuário.
4. **Nome de criança não vai para caminho de arquivo**, nome de pasta, log ou
   chave de cache. Os acervos endereçam arquivos pelo hash do conteúdo; o
   nome legível existe só no cabeçalho do download.
5. **Arquivos sensíveis ficam em disco privado** e são servidos por
   controller que aplica a Policy. Nada em `public/`.
6. **Auditoria sem conteúdo sigiloso.** Campos sob sigilo profissional são
   declarados em `AUDITORIA_SIGILOSA` no modelo; a auditoria registra que
   mudaram, não o que dizem.
7. **Segredos** (`.env`, senhas, `BACKUP_SENHA`) nunca entram no repositório,
   em comentário ou em mensagem de commit.

## 4. Arquitetura e convenções

### 4.1 Banco de dados

- **PostgreSQL é o banco oficial.** Tabelas de domínio em PascalCase
  (`"FichaAcolhimento"`), colunas em camelCase (`"dataAcolhimento"`), chaves
  estrangeiras em snake_case (`acolhido_id`). Há exceções históricas (por
  exemplo, `VisitaDomiciliar.idAcolhido`); siga a convenção da tabela que
  está sendo alterada.
- **Migrations de domínio em SQL nativo** via `DB::unprepared(<<<'SQL' ...)`,
  com `integer GENERATED BY DEFAULT AS IDENTITY`, constraints nomeadas e
  comentários `--` nas colunas cujo conteúdo não é óbvio. As tabelas
  `comentario_documento` e `notificacao_sistema` foram criadas com o Schema
  Builder; ao alterá-las, mantenha o padrão delas.
- **Nunca edite uma migration já executada.** Crie outra. Quem já rodou a
  antiga não receberia a mudança.
- **Toda migration tem `down()`.** Quando a reversão não recupera dados (uma
  tabela removida), diga isso no comentário.
- **Mudou o esquema, atualize a seed** `database/seeders/dados/dominio_sintetico.sql`
  na mesma entrega. `php artisan migrate:fresh --seed` precisa funcionar ao
  fim de toda mudança.
- **Modelos** declaram `$table` explicitamente e, nas tabelas de domínio,
  `$timestamps = false`.
- **Listas fechadas** são constantes no modelo (`Acolhido::SEXOS`,
  `FichaAcolhimento::ORGAOS_ORIGEM`, `Egresso::MOTIVOS_SAIDA`,
  `FichaAcolhimento::RELIGIOES`), no formato valor gravado => rótulo. O
  **valor gravado não muda** depois que existe registro com ele; o rótulo
  pode mudar. A validação usa `Rule::in(array_keys(...))`.

### 4.2 Autorização: duas barreiras

1. **Rota:** middleware `auth` e `active` em tudo o que é interno, e
   `role:PAPEL` nos grupos restritos (`routes/web.php`).
2. **Controller:** Policy do modelo (`$this->authorize(...)` ou
   `Gate::allows`) ou Gate nomeado (`ver-relatorios`, `gerenciar-backup`).

A rota nunca é a única barreira. Policies ficam em `app/Policies`, usam o
trait `ChecksUserType` e são registradas explicitamente em
`AppServiceProvider`. Regras que valem para todo o sistema:

- coordenação ativa lê tudo (`canViewEverything`);
- usuário inativo não faz nada;
- só o autor edita o próprio documento;
- acompanhamento psicológico é sigiloso: só psicólogos e coordenação leem;
- documento digitalizado vinculado a um registro segue a Policy do registro;
- não existe exclusão de usuário, só desativação, porque o usuário responde
  pela autoria do que produziu.

Busca, exportação e dossiê filtram **cada resultado** pela Policy: uma
consulta que reúne candidatos não autoriza nada sozinha.

### 4.3 Auditoria

- Modelos de domínio são observados pelo `AuditObserver` (lista em
  `AppServiceProvider`). Modelo novo de domínio entra nessa lista.
- Eventos que não são gravação de modelo (download, exportação, backup) usam
  `AuditRecorder::recordExternalChange()`.
- O filtro de privacidade descarta chaves que contenham `senha`, `hash`,
  `arquivo`, `token` e semelhantes (`EXCLUDED_ATTRIBUTE_PATTERN`). Escolha
  nomes de chave que não colidam com ele quando o valor precisa ficar na
  trilha (por exemplo, `nomeBackup`, e não `arquivo`).

### 4.4 Documentos em PDF

- O mapeamento registro → template → título → protocolo vive em
  `CatalogoDocumentos`. Tipo novo emitível entra lá, com um prefixo de
  protocolo **novo**: prefixos impressos nunca são reaproveitados.
- `EmissorDocumento` reaproveita o PDF enquanto o hash dos dados de entrada
  (`HashConteudo`) não muda; versões antigas ficam guardadas.
- **Mudou um template, incremente `documentos.versao_layout`** em
  `config/documentos.php`, com uma linha explicando a mudança. Sem isso, os
  PDFs antigos continuam sendo servidos.
- Valores impressos passam por `FormatoDocumento`, que escapa o HTML e marca
  a lacuna ("não informado"). Nunca imprima valor do banco sem escape.
- O mPDF entende um subconjunto de CSS: layout por tabela, seletores simples,
  sem flexbox nem grid. Confira o PDF gerado, não só o HTML.

### 4.5 Formulários

- Validação no servidor, sempre, com mensagens e nomes de atributo em
  português em `lang/pt_BR/validation.php`. A validação no navegador
  (`resources/js/validacao.js`) espelha a do servidor, não a substitui.
- Erro de validação devolve o formulário preenchido (`old()` em todos os
  campos, inclusive abas e campos de texto rico). Perder o que a equipe
  digitou é defeito.
- Texto rico usa o componente do Quill e a regra `TextoRicoTamanho` para
  limites de tamanho sobre o texto visível.
- Data e hora: o banco e a aplicação estão em UTC; exibição para a equipe no
  horário de Brasília quando o horário importa (o backup usa `backup.fuso`).
  Uma mudança global de fuso ainda está pendente de decisão da equipe.

### 4.6 Interface e acessibilidade

- Meta: **WCAG 2.2 nível AA**. Todo campo tem `<label for>` associado,
  contraste mínimo de 4,5:1, foco visível, nada depende só de cor.
- O menu de acessibilidade (tamanho de fonte e alto contraste) precisa
  continuar funcionando em toda tela nova: medidas em `rem`, cores pelas
  variáveis de `style.css` e conferência no modo de alto contraste.
- O Bootstrap vem da CDN e é usado pelo global `window.bootstrap`. **Nunca
  importe `bootstrap` no JS do Vite**: duas cópias registram cliques em
  dobro.
- Tela nova de módulo entra também no menu lateral
  (`partials/navigation.blade.php`), com a mesma condição de papel da rota.
- Textos de interface em português, sem gênero presumido ("o acesso foi
  desativado", e não "fulano foi desativado").

## 5. Comentários e documentação

- **Em português.**
- **Regra e motivo, sem histórico.** O comentário diz o que a regra é e por
  que existe: a exigência legal, a necessidade da instituição, a limitação
  técnica que não é óbvia. Não narra como o código chegou ali ("antes era
  assim", "depois da reunião", "corrigido o bug tal"); isso é papel do Git.
  Migrations são a exceção: nelas, o contexto da mudança de esquema faz parte
  do conteúdo.
- **Padrão de docblock:** PHPDoc (tags da PSR-19) no PHP e JSDoc no
  JavaScript.
  - Toda classe, trait e arquivo JS tem um bloco que diz sua
    responsabilidade.
  - Método público ganha docblock quando nome e tipos não contam a
    história toda: regra de negócio, autorização, efeito colateral
    (auditoria, notificação), exceção lançada, formato de retorno.
  - `@param`/`@return` só quando acrescentam algo ao tipo nativo, como o
    formato de um array (`array<string, int>`) ou o significado de `null`.
  - Arquivo JS usado pelas views por classes ou atributos `data-*`
    documenta esse contrato no cabeçalho (ver `validacao.js`).
  - Partials Blade e templates de PDF começam com "Recebe:" e as variáveis
    esperadas.
- **Não comente o óbvio.** `// Salva o registro` sobre `$registro->save()`
  só polui, assim como docblock em escopo, relacionamento ou predicado de
  nome autoexplicativo (`estaPendente(): bool`).
- **Comente o não óbvio:** a regra de sigilo por trás de uma Policy, o
  limite do mPDF que obriga a um seletor estranho, a razão de uma lista ser
  fechada.
- Comentário desatualizado é pior que nenhum. Ao mudar o código, revise o
  comentário ao lado.
- Documentação de operação (instalação, backup, restauração) vai em `docs/`;
  o `README.md` aponta para ela.

## 6. Estrutura

| Onde | O quê |
| --- | --- |
| `app/Http/Controllers` | Um controller por formulário ou tela; validação e autorização ficam aqui. |
| `app/Services` | Regras de negócio que atravessam telas: emissão, busca, relatórios, backup, fluxo de revisão. |
| `app/Support` | Utilitários sem estado: CPF, formatação de documento, hash, texto rico. |
| `app/Policies` | Quem lê e quem altera cada modelo. |
| `config/documentos.php` | Dados da instituição, vocabulário de tipos, versão de layout. |
| `resources/views/documentos` | Templates de PDF (isolados do layout de tela). |
| `database/seeders/dados` | Base sintética versionada. |
| `docs/` | Manuais de operação. |

Controllers magros: se a lógica serve a mais de uma tela ou merece teste
próprio, vai para um Service.

## 7. Testes e verificação

### 7.1 Suíte automatizada

- `php artisan test` roda em **SQLite em memória**. Cada classe de teste monta
  no `setUp()` só as tabelas de que precisa, com as colunas usadas, e cria
  usuários diretamente. Siga esse padrão; não dependa das migrations de
  PostgreSQL nos testes.
- Toda mudança de comportamento vem com teste. Regra de autorização vem com
  teste dos dois lados (quem pode e quem não pode), de preferência com
  `#[DataProvider]` cobrindo os papéis.
- Nomes de teste descrevem o comportamento em português:
  `test_psicologo_nao_cadastra_ficha`.
- A suíte inteira passa antes de qualquer entrega. Se um teste antigo quebrou
  por mudança intencional, ajuste-o e diga por quê.

### 7.2 Verificação real

O SQLite não substitui o ambiente de verdade. Verifique também:

- **Contra o PostgreSQL local** tudo o que usa SQL nativo, migrations, seed,
  `pg_dump`/`pg_restore` e consultas com recursos do PostgreSQL. Rode
  `php artisan migrate` (e, com autorização, `migrate:fresh --seed`).
- **No navegador** toda mudança de tela: clique de verdade (não só
  `element.click()` por script, que já escondeu defeito de sobreposição de
  modal), teclado, modo de alto contraste e fonte ampliada. Uma auditoria
  automática (axe-core) é bem-vinda, mas não basta.
- **No PDF gerado** toda mudança de template: abrir o arquivo e conferir
  cabeçalho, rodapé, quebras de página e lacunas.
- **Cenários adversos** em funcionalidades críticas (backup, restauração,
  upload): pasta inacessível, arquivo corrompido, senha errada, execução
  interrompida, valores vazios no `.env`.
- `npm run build` sem erro depois de mexer em JS ou CSS.

Arquivos temporários de verificação (scripts, dumps, prints) ficam fora do
repositório e são apagados ao fim.

## 8. Ambiente

- Windows, com PowerShell e Git Bash. No Git Bash, argumentos que começam
  com `/` podem ser convertidos em caminho; use `MSYS_NO_PATHCONV=1` quando
  necessário.
- PHP 8.4 e PostgreSQL 17 locais. Se `pg_dump` não estiver no PATH, configure
  `BACKUP_BIN_POSTGRES`.
- Após `git pull` com migration nova: `php artisan migrate`. Após mudança em
  `package.json`: `npm install`.
- Contas de teste e credenciais da base sintética estão no `README.md`.

## 9. Entrega e mensagem de commit

Ao concluir, o agente entrega:

1. resumo do que mudou, por arquivo ou por tema;
2. como foi verificado (testes, banco real, navegador, PDF);
3. o que ficou pendente, os riscos e as sugestões não implementadas;
4. comandos que a equipe precisa rodar (`migrate`, `npm install`...);
5. a mensagem de commit pronta, no padrão do projeto:

```text
Assunto curto no imperativo ou nominal, sem ponto final

Parágrafo em prosa explicando o que muda e por quê, do ponto de vista da
instituição e de quem usa o sistema.

Parágrafos seguintes para decisões técnicas relevantes, defeitos
encontrados e corrigidos no caminho e o que foi verificado.

Co-Authored-By: <modelo do agente> <noreply@...>
```

Português, linhas de até 72 caracteres, sem listas de arquivos (o diff já
mostra) e sem dados reais.

## 10. Decisões em aberto

Pontos que a equipe ainda vai decidir. Não os resolva por conta própria;
se o pedido esbarrar neles, pergunte.

- **PIA (Plano Individual de Atendimento):** será o documento central do
  acompanhamento. As tabelas `Anamnese` e `EvolucaoAcolhido` ficam como estão
  até a equipe receber o modelo da instituição.
- **Fuso horário da aplicação:** hoje UTC; exibir em horário de Brasília em
  todo o sistema é uma mudança global ainda não autorizada.
- **Papel de médico:** mantido sem formulário próprio enquanto a instituição
  não tiver o profissional.
