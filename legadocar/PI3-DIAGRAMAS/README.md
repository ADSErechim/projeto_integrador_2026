# PI3 - Diagramas de Arquitetura e Modelagem

Repositório contendo os diagramas UML e de banco de dados (DER) desenvolvidos para a documentação do **Projeto Integrador III (PI3)** — sistema de gestão de dossiê veicular, histórico de serviços e transferências.

Todos os diagramas estão versionados em formato vetorial (`.svg`) para manter a nitidez em qualquer nível de zoom.

---

## Estrutura de Diretórios

```text
PI3-DIAGRAMAS/
├── casos-uso/
│   ├── figura_1-caso-uso-autenticacao.svg
│   ├── figura_2-caso-uso-dossie.svg
│   └── figura_3-caso-uso-administrativo.svg
├── classes/
│   └── figura_4-diagrama-classes.svg
├── entidade-relacionamento/
│   ├── apendice_E-DER-Completo.svg
│   └── figura_10-DER-Dominio.svg
├── estados/
│   └── figura_9-estados.svg
└── sequencia/
    ├── figura_5-sequencia-inserir-veiculo.svg
    ├── figura_6-sequencia-inserir-servico.svg
    ├── figura_7-sequencia-transferir-historico.svg
    └── figura_8-sequencia-transferencias-travadas.svg

```

---

## Catálogo de Diagramas

### Casos de Uso (`casos-uso/`)

Mapeamento das interações entre os atores e as funcionalidades do sistema.

| Figura | Descrição | Arquivo |
| --- | --- | --- |
| **Figura 1** | Casos de Uso — Autenticação e controle de acesso | [Visualizar SVG](./casos-uso/figura_1-caso-uso-autenticacao.svg) |
| **Figura 2** | Casos de Uso — Gestão de dossiê veicular | [Visualizar SVG](./casos-uso/figura_2-caso-uso-dossie.svg) |
| **Figura 3** | Casos de Uso — Funcionalidades administrativas | [Visualizar SVG](./casos-uso/figura_3-caso-uso-administrativo.svg) |

### Diagrama de Classes (`classes/`)

Estrutura estática do domínio, atributos, métodos e relacionamentos entre entidades.

| Figura | Descrição | Arquivo |
| --- | --- | --- |
| **Figura 4** | Diagrama de Classes do sistema | [Visualizar SVG](./classes/figura_4-diagrama-classes.svg) |

### Diagramas de Sequência (`sequencia/`)

Fluxo cronológico de mensagens e chamadas entre objetos nos principais processos de negócio.

| Figura | Descrição | Arquivo |
| --- | --- | --- |
| **Figura 5** | Fluxo para inserção de veículo | [Visualizar SVG](./sequencia/figura_5-sequencia-inserir-veiculo.svg) |
| **Figura 6** | Fluxo para inserção de serviço no histórico | [Visualizar SVG](./sequencia/figura_6-sequencia-inserir-servico.svg) |
| **Figura 7** | Fluxo para transferência de histórico veicular | [Visualizar SVG](./sequencia/figura_7-sequencia-transferir-historico.svg) |
| **Figura 8** | Tratamento de transferências travadas/pendentes | [Visualizar SVG](./sequencia/figura_8-sequencia-transferencias-travadas.svg) |

### Diagrama de Estados (`estados/`)

Ciclo de vida e transições de status das entidades críticas do sistema.

| Figura | Descrição | Arquivo |
| --- | --- | --- |
| **Figura 9** | Diagrama de Estados | [Visualizar SVG](./estados/figura_9-estados.svg) |

### Entidade-Relacionamento (`entidade-relacionamento/`)

Modelagem relacional de dados, chaves primárias/estrangeiras e cardinalidades.

| Figura | Descrição | Arquivo |
| --- | --- | --- |
| **Figura 10** | DER — Visão de Domínio | [Visualizar SVG](./entidade-relacionamento/figura_10-DER-Dominio.svg) |
| **Apêndice E** | DER — Modelo Completo do banco de dados | [Visualizar SVG](./entidade-relacionamento/apendice_E-DER-Completo.svg) |

---
