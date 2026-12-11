# LegadoCar

**Plataforma Digital de Rastreabilidade e Histórico de Manutenção Veicular**

Projeto Integrador III apresentado ao Curso Superior de Tecnologia em Análise e Desenvolvimento de Sistemas do **IFRS – Campus Erechim (2026)**.

## Sobre o Projeto
O **LegadoCar** é um MVP desenvolvido para proprietários particulares centralizarem registros de manutenção veicular, armazenarem comprovantes digitais e realizarem a transferência íntegra do histórico do automóvel entre proprietários, reduzindo a assimetria informacional em processos de compra e venda.

## Integrantes
- [**André Marcos Scopel**](https://github.com/Andrescopel)
- [**Jonathan Rossetto de Fraga**](https://github.com/JonathanRFraga1)
- [**William Alves**](https://github.com/williamwa7)

**Orientador:** Prof. Me. Gabriel Paniz Patzer

## Estrutura desta Entrega
O projeto foi desenvolvido de forma distribuída na organização [ADS-PI3-2026](https://github.com/ADS-PI3-2026). Esta pasta contém um snapshot estático dos repositórios para fins de entrega acadêmica:

| Pasta | Repositório Original | Stack / Ferramentas | Responsabilidade |
| :--- | :--- | :--- | :--- |
| [`./PI3-API`](./PI3-API) | [PI3-API](https://github.com/ADS-PI3-2026/PI3-API) | Laravel (PHP 8.5), MySQL, Cloudflare R2, Resend | API RESTful, regras de negócio, filas/agendador e persistência |
| [`./PI3-Front`](./PI3-Front) | [PI3-Front](https://github.com/ADS-PI3-2026/PI3-Front) | Next.js (React), PWA | Interface *mobile-first* do proprietário e painel administrativo (Backoffice) |
| [`./PI3-Docker`](./PI3-Docker) | [PI3-Docker](https://github.com/ADS-PI3-2026/PI3-Docker) | Docker, Docker Compose | Orquestração e reprodutibilidade do ambiente local |
| [`./PI3-DIAGRAMAS`](./PI3-DIAGRAMAS) | [PI3-DIAGRAMAS](https://github.com/ADS-PI3-2026/PI3-DIAGRAMAS) | UML, Mermaid, dbdiagram.io | Casos de Uso, Classes, Sequência, Estados e DER |

> O histórico completo de commits, issues e pull requests pode ser consultado nos repositórios originais da organização.

## Principais Funcionalidades (MVP)
- **Cadastro padronizado:** Integração com API da Tabela FIPE, validação de placa (antiga/Mercosul) e RENAVAM, com limite de 5 veículos ativos por conta.
- **Histórico e comprovantes:** Registro de manutenções com trava progressiva de quilometragem, coerência temporal e upload seguro de comprovantes (PDF, JPG, PNG até 10 MB no Cloudflare R2).
- **Alertas preventivos:** Agendamento de revisões por data e/ou quilometragem com conversão direta em registro de manutenção.
- **Transferência de titularidade (Duplo Aceite):** Fluxo bidirecional (*Push/Pull*) com validação cruzada de códigos OTP (validade de 48h e limite de 3 tentativas) e mediação administrativa via RENAVAM no Backoffice.
- **Privacidade e Auditoria (LGPD):** Registros de antigos proprietários em modo somente leitura (sem exposição de anexos anteriores), ofuscamento de identidade, anonimização na exclusão de conta e trilha de auditoria polimórfica.
- **Relatórios e Offline Parcial:** Exportação do dossiê completo em PDF e preservação local de rascunhos de formulários na PWA.

## Infraestrutura de Produção
- **Front-end (PWA):** Vercel ([`legadocar.com.br`](https://legadocar.com.br))
- **Back-end (API, Worker, Scheduler e MySQL):** Railway (`api.legadocar.com.br`)
- **Storage e Mensageria:** Cloudflare R2 e Resend

## Documentação
- **Relatório final:** [`relatorio-legadocar.pdf`](./relatorio-legadocar.pdf)

## Como Executar
As instruções de configuração de variáveis de ambiente (`.env.example`), subida dos contêineres e execução local estão documentadas nos respectivos `README.md` internos de `./PI3-Docker`, `./PI3-API` e `./PI3-Front`.