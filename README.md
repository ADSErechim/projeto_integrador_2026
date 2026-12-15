# Cedar Planejados — E-commerce integrado a um ambiente 3D

> **Aqui o móvel do seu sonho é você quem cria.**

Plataforma de e-commerce para uma marcenaria artesanal, integrada a um módulo 3D em que o cliente monta o ambiente, escolhe os módulos e envia o orçamento. Projeto Integrador II do curso de Tecnologia em Análise e Desenvolvimento de Sistemas do **IFRS – Campus Erechim**.


## Sumário

- [Objetivo e descrição](#objetivo-e-descrição)
- [Funcionalidades](#funcionalidades)
- [Tecnologias](#tecnologias)
- [Arquitetura](#arquitetura)
- [Instalação e execução](#instalação-e-execução)
- [Como usar](#como-usar)
- [Rotas da API](#rotas-da-api)
- [Segurança e LGPD](#segurança-e-lgpd)
- [Limitações conhecidas](#limitações-conhecidas)
- [Equipe](#equipe)

## Objetivo e descrição

### O problema

Marcenarias artesanais dependem do boca a boca e do atendimento presencial. Os grandes sites de móveis vendem peças padronizadas e perdem o contato consultivo, que é justamente o diferencial de quem fabrica sob medida. O cliente também não consegue saber se um móvel cabe no seu espaço antes de pedir.

### A solução

O sistema dá à marcenaria uma presença digital sem abrir mão do atendimento consultivo:

- o cliente **consulta e filtra o catálogo** de módulos (cozinha: gabinetes de piso, aéreos, nichos, torres quentes e tamponamentos);
- **visualiza os módulos em 3D**, informando as medidas do ambiente e vendo só os que cabem nele;
- **monta e envia um orçamento**, guarda favoritos, conversa com a marcenaria e acompanha o pedido;
- **paga pelo PagBank** (checkout e webhook);
- a equipe usa uma **área administrativa com três níveis de acesso** para gerenciar produtos, orçamentos, mensagens, status dos pedidos e administradores, com **notificações por e-mail** ao cliente.

O catálogo vem de um catálogo de módulos de cozinha da marcenaria, com 224 módulos. O preço de cada módulo é calculado pela fração de chapa de MDF usada, mais ferragens e fita de borda, com margem de 28%.

## Funcionalidades

| Perfil | O que pode fazer |
|---|---|
| **Visitante** | Consultar o catálogo, filtrar e pesquisar produtos, ver detalhes e visualizar o produto em 3D, cadastrar-se e entrar |
| **Cliente** | Tudo do visitante, mais: montar e enviar orçamento, favoritos, mensagens à marcenaria, acompanhar pedidos, pagar pelo PagBank e gerenciar o perfil |
| **Subadministrador** | Incluir produtos e editar seus dados (sem alterar preço nem remover), acompanhar orçamentos, responder mensagens e atualizar o status dos pedidos |
| **Administrador** | Tudo do subadministrador, mais: alterar preços e remover produtos (o produto passa a inativo, sem perder o histórico) |
| **Administrador chefe** | Tudo do administrador, mais: cadastrar administradores, definir o nível de acesso e ativar ou desativar contas |

Status do pedido: pendente, em análise, em produção, produzido, em transporte, entregue e cancelado. A situação do pagamento só muda quando o PagBank confirma.

## Tecnologias

| Camada | Tecnologias |
|---|---|
| **Banco de dados** | MySQL (esquema `cedar_planejados`, compartilhado com o módulo 3D), acesso por PDO |
| **Back-end** | PHP 8.1+, API REST em JSON, URLs amigáveis com Apache `mod_rewrite` (`.htaccess`) |
| **Autenticação** | Token JWT (HS256, 8 horas), senhas com `password_hash` (bcrypt) |
| **Front-end** | HTML, CSS e JavaScript, Bootstrap 5.3, fontes Playfair Display e Inter (Google Fonts) |
| **Módulo 3D** | JavaScript, modelos em formato GLB lidos do mesmo banco |
| **Integrações** | PagBank (checkout e webhook), e-mail por SMTP do Gmail |
| **Ambiente** | XAMPP (Apache, PHP e MySQL), Git e GitHub |

## Arquitetura

![Arquitetura da plataforma]

O front-end do e-commerce e o módulo 3D são dois sites separados que conversam por três caminhos:

1. **Banco de dados:** os dois leem o mesmo MySQL. O produto cadastrado no painel (nome, preço, medidas, foto e arquivo GLB) aparece automaticamente no 3D.
2. **URL:** o botão **Ver em 3D** abre o módulo 3D com `?produto=<id>`; sem o parâmetro, o cliente começa do zero.
3. **Carrinho no navegador:** o 3D grava a composição em `localStorage` (chave `cedar_carrinho`) e volta ao e-commerce, que mostra os itens no orçamento.

> O carrinho compartilhado funciona porque os dois módulos rodam na **mesma origem** (`localhost`). Em domínios diferentes seria preciso outra solução, como passar os itens pela URL ou pela API.

### Fluxo do pagamento pelo PagBank

![Fluxo do pagamento]

O servidor não confia na notificação recebida: consulta a transação na API do PagBank, confere o valor, ignora confirmações repetidas e só então marca o pedido como pago.

### Estrutura do repositório

```
modulo-ecommerce/
├── .htaccess                 rotas amigáveis da API (/api/...)
├── backend/
│   ├── config/               database.php, token e seguranca (modelos .example.php)
│   ├── helpers/              resposta, autenticação, token, catálogo, arquivos
│   ├── rf01/ rf02/ ...       um diretório por requisito funcional
│   └── uploads/              fotos e modelos 3D enviados (fora do Git)
├── frontend/
│   ├── assets/               
├── css/
│   ├── style.css            estilos da página principal
│   ├── catalogo-modulos.css estilos do catálogo de módulos
│   └── painel.css           estilos do perfil e do painel do administrador
├── js/
│   ├── api.js               comunicação com a API (fetch) e sessão
│   ├── main.js              login / cadastro
│   ├── catalogo.js          catálogo de módulos (lista, filtros e detalhes pela API)
│   ├── orcamento.js         orçamento: itens, envio e edição
│   ├── favoritos.js         favoritos: lista, adicionar ao orçamento e remover
│   ├── perfil.js            perfil e mensagens do cliente
│   └── admin.js             painel do administrador
│   └── README/              
└────────


## Instalação e execução

### Pré-requisitos

- [XAMPP](https://www.apachefriends.org/) (ou Apache + PHP + MySQL equivalentes)
- **PHP 8.1 ou superior**, com as extensões `pdo_mysql` e `mbstring` (já vêm ativas no XAMPP) e `curl` para a integração com o PagBank
- **Apache com `mod_rewrite` ativo** e `AllowOverride All` na pasta do projeto
- **MySQL** em execução
- Git

### Passo a passo

**1. Clonar o repositório dentro da pasta pública do Apache**

```bash
# Windows (XAMPP):   C:\xampp\htdocs
# Linux:             /var/www/html
git clone https://github.com/<usuario>/<repositorio>.git cedar-planejados-3d
```

**2. Criar o banco de dados e importar o esquema**

```bash
mysql -u root -p -e "CREATE DATABASE cedar_planejados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p cedar_planejados < <caminho-do-script-do-esquema>.sql
```

O esquema unificado tem 11 tabelas: administrador, cidade, usuário, categoria, produto, material do produto, modelo tridimensional, orçamento, item do orçamento, favorito e contato. Depois do esquema, execute os scripts de migração e os de carga do catálogo (224 módulos), que podem ser rodados mais de uma vez sem duplicar produtos.

**3. Configurar o back-end**

Copie os modelos e troque os valores. Os arquivos reais ficam fora do Git (`.gitignore`).

```bash
cd modulo-ecommerce/backend/config
cp token.example.php token.php           # defina JWT_SEGREDO (frase longa e aleatória)
cp seguranca.example.php seguranca.php   # defina CODIGO_CADASTRO_ADMIN
```

Em `database.php`, confira as credenciais do MySQL (`DB_HOST`, `DB_NOME`, `DB_USUARIO`, `DB_SENHA`). No XAMPP, o padrão é o usuário `root`. Em qualquer ambiente fora da sua máquina, use um usuário próprio com privilégios mínimos.

O e-mail (SMTP do Gmail) e o PagBank também têm arquivos de configuração em `backend/config/`. Sem eles, o envio de e-mails falha sem derrubar a operação, e o pagamento funciona em modo simulado.

**4. Permitir escrita na pasta de uploads**

```bash
mkdir -p modulo-ecommerce/backend/uploads
chmod -R 775 modulo-ecommerce/backend/uploads   # Linux/macOS
```

**5. Iniciar os serviços e testar a API**

Inicie **Apache** e **MySQL** no painel do XAMPP e teste:

```bash
curl http://localhost/cedar-planejados-3d/modulo-ecommerce/api/categorias
```

Uma resposta em JSON com as categorias confirma que o banco e o `.htaccess` estão funcionando.

**6. Abrir o site**

Aponte o front-end para a API, ajustando a URL base no módulo de acesso à API (por exemplo, `js/api.js`):

```js
const API_URL = "http://localhost/cedar-planejados-3d/modulo-ecommerce/api";
```

Em seguida, acesse `http://localhost/cedar-planejados-3d/modulo-ecommerce/frontend/` no navegador. Abra o módulo 3D também por `localhost`, para compartilhar o carrinho.

### Problemas comuns

| Sintoma | Causa provável |
|---|---|
| `404` em todas as rotas `/api/...` | `mod_rewrite` desligado ou `AllowOverride None`; reinicie o Apache depois de ajustar |
| Erro de CORS no navegador | Front-end e API em endereços diferentes; confira o `API_URL` e os cabeçalhos em `helpers/resposta.php` |
| `500` ao cadastrar ou entrar | Falta `token.php` ou `seguranca.php` em `backend/config/`, ou credenciais erradas em `database.php` |
| Upload de foto ou GLB falha | Sem permissão de escrita em `backend/uploads/` ou limite de upload do PHP abaixo de 30 MB |

## Como usar

### Fluxo do cliente

1. **Explore o catálogo.** Busque por nome ou código, filtre por categoria e faixa de preço e abra os detalhes do módulo.
2. **Veja em 3D.** Clique em **Ver em 3D**. Informe largura, altura e profundidade do ambiente em centímetros, e o sistema mostra só os módulos que cabem. Arraste os módulos para a cena, gire e posicione. O sistema impede que um módulo saia do ambiente ou atravesse outro.
3. **Monte o orçamento.** Clique em orçamento no 3D (ou adicione do catálogo ou dos favoritos). A composição vai para a tela **Meu orçamento**.
4. **Entre ou cadastre-se** e envie o orçamento à marcenaria. Ele é registrado como *pendente*.
5. **Acompanhe e pague.** Em **Orçamentos enviados**, veja o status e o valor, e use **Pagar com PagBank** para escolher PIX, boleto, crédito em até 12 parcelas ou débito.
6. **Fale com a marcenaria** pela área de mensagens e acompanhe as respostas.

### Fluxo da equipe

- Entre com e-mail e senha de administrador. O token vale 8 horas e libera as funções do nível da conta.
- Cadastre e edite produtos, com foto e modelo 3D. Responda mensagens, consulte orçamentos e atualize o status dos pedidos. O cliente recebe e-mail a cada mudança.
- O administrador chefe cadastra a equipe e desativa contas (a desativação impede o login na hora e preserva o histórico).

### Usando a API diretamente

Todas as rotas usam JSON. As rotas protegidas exigem `Authorization: Bearer <token>`.

```bash
BASE=http://localhost/cedar-planejados-3d/modulo-ecommerce/api

# 1) Cadastrar um cliente
curl -X POST $BASE/usuarios -H "Content-Type: application/json" -d '{
  "nome": "Maria Silva", "email": "maria@exemplo.com", "telefone": "(54) 99999-0000",
  "endereco": "Rua das Flores, 100, Erechim/RS", "senha": "senha-forte-123",
  "consentimento_lgpd": true }'

# 2) Entrar (a resposta traz o token, o tipo de conta e os dados do usuário)
curl -X POST $BASE/login -H "Content-Type: application/json" \
     -d '{ "email": "maria@exemplo.com", "senha": "senha-forte-123" }'

# 3) Buscar produtos com filtros
curl "$BASE/produtos?q=aereo&id_categoria=2&preco_min=100&preco_max=500&ordenar=preco&pagina=1"

# 4) Favoritar um produto
curl -X POST $BASE/favoritos -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" -d '{ "id_produto": 12 }'

# 5) Criar um orçamento (para alterar um existente, envie também "id_orcamento")
curl -X POST $BASE/orcamentos -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" -d '{
  "itens": [ { "id_produto": 10, "quantidade": 2 }, { "id_produto": 15, "quantidade": 1 } ] }'

# 6) Enviar uma mensagem à marcenaria
curl -X POST $BASE/contatos -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" \
     -d '{ "assunto": "Prazo de entrega", "mensagem": "Qual o prazo para 3 módulos?" }'
```

Respostas de erro seguem o padrão `{ "sucesso": false, "mensagem": "..." }`, com os códigos 400 (dados inválidos), 401 (não autenticado), 403 (sem permissão), 404 (não encontrado) e 409 (conflito, como e-mail já cadastrado).

### Testando o pagamento sem conta no PagBank

Sem as credenciais do PagBank configuradas, o sistema usa o **modo simulado**: a página de pagamento faz o papel do PagBank, e você escolhe **Simular pagamento aprovado** ou **recusado** (imagens na seção [Capturas de tela](#capturas-de-tela)). Para ativar o pagamento real, o marceneiro precisa ter conta no PagBank, e o servidor precisa estar acessível na internet com HTTPS para receber o webhook. Informe, no arquivo `backend/config/pagbank.php`, o e-mail e o token da conta.

## Rotas da API

| Método | Rota | Acesso |
|---|---|---|
| POST | `/api/usuarios` | Público |
| POST | `/api/administradores` | Exige código de acesso (ver [Limitações](#limitações-conhecidas)) |
| POST | `/api/login` | Público |
| GET | `/api/produtos`, `/api/produtos/{id}`, `/api/produtos/filtros`, `/api/categorias` | Público |
| POST | `/api/produtos` | Administrador |
| PUT, DELETE | `/api/produtos/{id}` | Administrador (o sub não altera preço nem remove) |
| POST, DELETE | `/api/produtos/{id}/foto` e `/modelo-3d` | Administrador |
| GET | `/api/admin/produtos` | Administrador |
| GET, POST | `/api/orcamentos` | Cliente |
| GET, POST, DELETE | `/api/favoritos` e `/api/favoritos/{id_produto}` | Cliente |
| GET, POST | `/api/contatos` | Cliente |
| POST | `/api/orcamentos/{id}/pagamento` | Cliente |
| POST | `/api/pagbank/notificacao` | PagBank (webhook público) |
| GET, PUT | `/api/perfil` e `/api/perfil/senha` | Usuário e administrador |
| GET, PUT | `/api/admin/orcamentos`, `/api/admin/contatos` | Administrador (qualquer nível) |
| GET, PUT | `/api/admin/administradores` | Administrador chefe |

## Segurança e LGPD

- Senhas gravadas só como hash (`password_hash`), com mínimo de 8 caracteres.
- Token JWT assinado, com validade de 8 horas. O nível do administrador é conferido **no servidor** a cada requisição, e contas desativadas perdem o acesso imediatamente.
- Consultas ao banco parametrizadas (PDO), contra injeção de SQL.
- Dados de cartão nunca passam pelo sistema: são digitados no ambiente do PagBank.
- Segredos (`token.php`, `seguranca.php`, credenciais de SMTP e PagBank) ficam fora do Git. **Nunca** os envie ao repositório.
- O cadastro exige aceite da política de privacidade (`consentimento_lgpd`).

## Limitações conhecidas

- O pagamento foi desenvolvido e testado em **modo simulado**. Não houve teste com o PagBank real nem com o ambiente de testes (sandbox).
- Os testes foram **manuais**, em ambiente local. Não há testes automatizados nem testes de usabilidade com usuários reais.
- A publicação em produção, **com HTTPS**, ainda é trabalho futuro. Hoje o ambiente é local (`localhost`).
- O CORS da API está aberto (`*`) para desenvolvimento. Em produção, restrinja ao domínio do front-end.
- O cadastro de administrador usa um código de acesso definido em `seguranca.php`. Pela regra de negócio do projeto, apenas o administrador chefe deveria cadastrar administradores, e o código deve ser alinhado a essa regra antes da publicação.
- O carrinho compartilhado entre e-commerce e módulo 3D exige a mesma origem.
- Ainda não há rotas de exportação e de exclusão de conta pelo próprio titular (direitos do Art. 18 da LGPD), que estão previstas como melhoria.

## Equipe

Projeto Integrador II — Tecnologia em Análise e Desenvolvimento de Sistemas, **IFRS – Campus Erechim** (2026).

- **Stefany Vallari**
- **Tainara Zago**
- Módulo 3D desenvolvido pelas demais integrantes do Projeto Integrador.
- Orientador: **Ernani Gottardo**