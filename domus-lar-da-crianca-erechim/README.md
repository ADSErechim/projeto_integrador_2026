# Domus

Sistema de gestão documental do **Lar da Criança de Erechim** (Associação
Beneficente Lar da Criança Edir Bisognin Goelzer), instituição de acolhimento
institucional de crianças e adolescentes. Projeto Integrador desenvolvido no
IFRS – Campus Erechim.

O Domus substitui o registro em papel dos atendimentos da equipe técnica:
cada formulário gera um PDF padronizado, com cabeçalho da instituição,
assinaturas e hash de integridade, e todo acesso fica registrado em auditoria.
Os dados de crianças e adolescentes são sensíveis (ECA e LGPD), por isso o
acesso é sempre filtrado pelo papel do usuário.

## Papéis e módulos

| Papel | O que faz no sistema |
| --- | --- |
| Coordenador | Cadastra e ativa/desativa colaboradores, revisa documentos (comentários por campo), emite relatórios gerenciais, gerencia o backup e também registra fichas de acolhimento. |
| Assistente Social | Ficha de acolhimento, visita domiciliar e documento de egresso. |
| Psicólogo | Acompanhamento psicológico (sigiloso: só psicólogos e coordenação leem). Consulta as fichas, sem criá-las. |
| Médico | Acesso aos registros de saúde (histórico de saúde e documentos digitalizados desse tipo); ainda não há formulário próprio. |

Funcionalidades comuns a todos os usuários ativos: busca e exportação de
documentos (PDF individual ou dossiê ZIP do acolhido), digitalização do acervo
em papel, notificações internas e menu de acessibilidade (tamanho de fonte e
alto contraste, WCAG 2.2 AA).

### Acesso e senhas

O login é pelo CPF. O sistema não envia e-mail, então a senha nunca é
recuperada pelo próprio usuário:

- a coordenação cadastra o colaborador com uma **senha provisória** e a
  entrega pessoalmente; no primeiro acesso, o sistema só libera a tela de
  troca de senha até que ele crie a sua;
- quem esquece a senha procura a coordenação, que define uma nova senha
  provisória pela lista da equipe ("Senha"), com a mesma troca obrigatória;
- qualquer usuário troca a própria senha pelo menu lateral ("Alterar Senha"),
  informando a atual.

## Tecnologias

- PHP 8.3+ com Laravel 13
- PostgreSQL 17 (o schema usa SQL próprio do PostgreSQL; não roda em MySQL)
- Blade + Bootstrap 5.3 (CDN) + Vite; Quill para os campos de texto rico
- mPDF para os documentos em PDF
- PHPUnit (os testes rodam em SQLite em memória)

Extensões PHP necessárias: `pdo_pgsql`, `mbstring`, `gd`, `zip`, `fileinfo`.
O backup usa `pg_dump`/`pg_restore`, que acompanham a instalação do
PostgreSQL.

## Como rodar localmente

```powershell
composer install
npm install
npm run build

copy .env.example .env
php artisan key:generate
```

No `.env`, ajuste a conexão (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) e
mantenha `APP_LOCALE=pt_BR`, que traduz as mensagens de validação. Defina
também `BACKUP_SENHA` se for usar o módulo de backup.

Crie o banco vazio no PostgreSQL e rode as migrations com a base sintética:

```powershell
php artisan migrate --seed
php artisan serve
```

O sistema fica em <http://127.0.0.1:8000/>. Durante o desenvolvimento,
`npm run dev` recompila CSS e JS a cada alteração.

### Recriar a base

```powershell
php artisan migrate:fresh --seed
```

**Apaga todos os dados do banco local.** Os PDFs e escaneados que estavam no
disco ficam órfãos; recolha-os com `php artisan documentos:limpar-orfaos --aplicar`.

## Contas de teste

Todos os dados da base são **sintéticos**: nomes, CPFs e históricos foram
inventados para desenvolvimento. Nunca carregue dados reais de acolhidos em
um ambiente de desenvolvimento.

Todas as contas usam a senha `Domus@123`. O CPF pode ser digitado com ou sem
pontuação.

| Conta | Papel | CPF |
| --- | --- | --- |
| Coordenador de Teste | Coordenador | `529.982.247-25` |
| Assistente Social de Teste | Assistente Social | `111.444.777-35` |
| Psicologo de Teste | Psicólogo | `123.456.789-09` |
| Medico de Teste | Médico | `987.654.321-00` |
| Marlene Chiapinotto Vidor | Coordenadora | `174.784.424-12` |
| Tatiane Follmann Ourique | Assistente Social | `652.175.617-69` |
| Douglas Reginatto Alves | Assistente Social | `959.278.926-63` |
| Camila Zanatta Bordignon | Psicóloga | `110.405.012-90` |
| Eduardo Perondi Lazzarotto | Psicólogo | `348.108.268-13` |
| Simone Bortolotto Frare | Médica (inativa) | `066.740.094-07` |
| Rodrigo Menegat Schuinski | Médico (inativo) | `808.914.169-27` |

As quatro primeiras vêm de `UsuariosTesteSeeder` (que pode ser rodado de novo
sem duplicar contas: `php artisan db:seed --class=UsuariosTesteSeeder`). As
demais são a equipe fictícia da base sintética
(`database/seeders/dados/dominio_sintetico.sql`) e aparecem como autoras dos
documentos. Os dois médicos estão inativos e não conseguem entrar; para testar
esse papel, use o `Medico de Teste`.

Nenhuma dessas contas está com senha provisória, então todas entram direto.
Para ver a troca obrigatória, cadastre um colaborador pela coordenação, ou
redefina a senha de alguém na lista da equipe.

Estas contas existem apenas para desenvolvimento. Não use esta senha nem estes
usuários em produção.

## Testes

```powershell
php artisan test
```

Os testes não tocam no PostgreSQL: cada classe monta em SQLite (memória) só as
tabelas de que precisa. O comportamento que depende do PostgreSQL de verdade
(backup e restauração, por exemplo) foi validado também contra o banco local.

## Comandos próprios

| Comando | Para quê |
| --- | --- |
| `php artisan backup:gerar` | Gera um backup completo, cifrado com `BACKUP_SENHA`. |
| `php artisan backup:verificar [arquivo]` | Confere a integridade de um backup sem alterar nada. |
| `php artisan backup:restaurar <arquivo> --banco=<nome>` | Restaura um backup num banco vazio. |
| `php artisan documentos:limpar-orfaos [--aplicar]` | Lista (ou remove) arquivos do acervo sem registro no banco. |
| `php artisan documento:teste [tipo] [--html]` | Gera PDFs de exemplo para ajustar o layout dos documentos. |

O backup noturno depende do agendador do Laravel; a configuração no Windows e
no Linux, a guarda da senha e o roteiro de restauração estão em
[docs/BACKUP.md](docs/BACKUP.md).

## Estrutura

```text
app/
  Console/Commands/   comandos artisan (backup, limpeza do acervo, PDFs de teste)
  Http/Controllers/   um controller por formulário ou tela
  Http/Middleware/    papel exigido, usuário ativo e auditoria de requisições
  Models/             tabelas do domínio (nomes em PascalCase, como no banco)
  Policies/           quem lê e quem edita cada tipo de documento
  Services/           regras de negócio: emissão de PDF, busca, relatórios, backup
  Support/            utilitários (CPF, texto rico, hash de conteúdo)
config/documentos.php catálogo de tipos de documento e dados da instituição
config/backup.php     pasta, senha, horário e retenção do backup
database/migrations/  schema em SQL do PostgreSQL
database/seeders/     base sintética e contas de teste
resources/views/      telas (Blade) e, em documentos/, os modelos de PDF
docs/                 documentação de operação
AI_Guidelines/        diretrizes para agentes de IA que trabalham no código
```

## Equipe

Desenvolvido por estudantes do IFRS – Campus Erechim (Anael, Jenyfer e Lucas),
em parceria com o Lar da Criança de Erechim.
