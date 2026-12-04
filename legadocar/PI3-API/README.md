# LegadoCar API

API RESTful desenvolvida em **Laravel** para gestão de histórico veicular, controle de manutenções preventivas e transferência segura de propriedade entre usuários.

---

## Principais Funcionalidades

- **Gestão de Veículos e Manutenções:** Registro completo de histórico de serviços por veículo, suporte a anexos (notas fiscais, comprovantes) e alertas configuráveis de manutenção.
- **Formulários Dinâmicos por Serviço:** Suporte a tipos de serviço com campos customizáveis gerenciados pelo painel administrativo.
- **Transferência de Propriedade:** Fluxo auditável iniciado pelo proprietário atual ou pelo comprador, validado por código de confirmação e com suporte a mediação administrativa.
- **Segurança e Step-up Authentication:** Autenticação via token (`auth:api`), controle de acesso por perfil (`role:admin`), rate limiting por endpoint e exigência de **OTP (One-Time Password)** via e-mail para operações críticas (exclusão de conta/veículo, troca de e-mail e alteração de tipo de placa).
- **Auditoria e Governança:** Trilha de auditoria (`audit-logs`) e gestão centralizada de parâmetros e termos legais do sistema.

---

## Arquitetura e Decisões Técnicas

- **Disparo Assíncrono de OTP via API HTTP:** O envio de códigos OTP e notificações utiliza a API HTTP do **Resend** processada pelo **Laravel Scheduler** em intervalos sub-minuto (`10s`), mantendo a latência das requisições HTTP baixa sem exigir infraestrutura adicional de filas dedicadas.
- **Observabilidade Cloud-Native (12-Factor App):** Em produção (**Railway**), os logs são emitidos em `stderr` no formato JSON estruturado (`RailwayJsonFormatter`) enriquecidos com contexto da requisição (`url`, `method`, `ip`, `user_id`), permitindo monitoramento separado entre a API e o Scheduler. Em desenvolvimento local, os erros são armazenados em arquivos diários (`daily_errors`).
- **Prevenção contra IDOR:** Uso de *Scoped Route Bindings* nos recursos aninhados (como alertas de manutenção de um veículo e campos de um tipo de serviço) para garantir integridade relacional nas consultas.

---

## Stack Tecnológica

- **Linguagem & Framework:** PHP 8.x / Laravel
- **Autenticação & Segurança:** API Token Auth (`auth:api`), Middleware customizado de OTP (`ensure.otp`), RBAC (`role:admin`)
- **Mensageria / E-mail:** Resend (HTTP API) + Laravel Scheduler
- **Infraestrutura:** Docker (ambiente local) e Railway / Nixpacks (produção)

---

## Como Executar Localmente

### Pré-requisitos
- PHP 8.2+ e Composer (ou Docker / Docker Compose)
- Banco de dados relacional (MySQL / PostgreSQL)
- Chave de API do Resend para disparo de e-mails

### Passo a passo

1. **Clone o repositório e acesse a pasta do projeto:**
   ```bash
   git clone <URL_DO_REPOSITORIO>
   cd <PASTA_DO_PROJETO>
   ```

2. **Configure as variáveis de ambiente:**
   ```bash
   cp .env.example .env
   ```
   Preencha as credenciais do banco de dados, chaves de autenticação e a chave da API do Resend (`RESEND_API_KEY`).

3. **Instale as dependências e gere a chave da aplicação:**
   ```bash
   composer install
   php artisan key:generate
   ```

4. **Execute as migrations e seeders:**
   ```bash
   php artisan migrate --seed
   ```

5. **Inicie o servidor e o agendador de tarefas:**
   ```bash
   php artisan serve
   php artisan schedule:work
   ```

---

## Variáveis de Ambiente Principais

| Variável | Descrição | Exemplo |
| :--- | :--- | :--- |
| `APP_ENV` | Ambiente de execução | `local` / `production` |
| `DB_CONNECTION` | Driver do banco de dados | `mysql` / `pgsql` |
| `RESEND_API_KEY` | Chave de autenticação da API do Resend | `re_xxxxxxxxx` |
| `LOG_CHANNEL` | Canal principal de logs do Laravel | `stack` |
| `LOG_STACK` | Canais ativos (`daily_errors` local / `stderr` nuvem) | `stderr` |
| `LOG_LEVEL` | Nível mínimo de severidade registrado | `error` |

---

## Visão Geral dos Endpoints (`/api`)

| Grupo | Prefixo | Descrição |
| :--- | :--- | :--- |
| **Autenticação** | `/api/auth` | Pré-cadastro, validação de e-mail, login, refresh e recuperação de senha |
| **Perfil & OTP** | `/api/me`, `/api/otp` | Dados do usuário autenticado, solicitação e validação de códigos OTP |
| **Veículos** | `/api/vehicles` | CRUD de veículos, alteração de placa e alertas de manutenção |
| **Manutenções** | `/api/maintenances` | Registro de serviços realizados e upload/download de anexos |
| **Transferências** | `/api/transfers` | Solicitação, validação e cancelamento de transferência de propriedade |
| **Administração** | `/api/admin` | Gestão de usuários, tipos de serviço, mediação de transferências e auditoria |

---

## Testando os Endpoints (`requests.http`)

O repositório conta com o arquivo [`requests.http`](./requests.http) contendo os exemplos de requisições prontas para testar todos os fluxos da API sem depender de ferramentas externas:

1. Abra o arquivo `requests.http` no **VS Code** (com a extensão [REST Client](https://marketplace.visualstudio.com/items?itemName=humao.rest-client)) ou em IDEs **JetBrains** (PhpStorm / IntelliJ).
2. Ajuste a variável de URL base no topo do arquivo (`http://localhost:8000/api` para local ou a URL de produção).
3. Clique em **Send Request** acima de qualquer endpoint para executar e inspecionar a resposta.
