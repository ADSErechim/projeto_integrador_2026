# Integração front-end (Cedar Planejados) ↔ back-end (PHP)

O front envia JSON com `fetch` (`js/api.js`). Os nomes dos campos são os mesmos que a API lê em `$entrada[...]`.

## Onde colocar
Pasta sugerida pelo `.htaccess` do back-end (XAMPP/htdocs):

```
modulo-ecommerce/
├── .htaccess
├── backend/
└── frontend/   <- conteúdo desta pasta (index.html, css/, js/, assets/...)
```

Endereço da API: variável `API_URL` em `js/api.js`
(padrão: `http://localhost/cedar-planejados-3d/modulo-ecommerce/api`).

## Formulário → rota → JSON

| Ação | Rota | JSON enviado |
|---|---|---|
| Entrar (cliente ou admin) | `POST /api/login` | `{ email, senha }` |
| Criar conta de cliente | `POST /api/usuarios` | `{ nome, email, telefone, cep, uf, cidade, bairro, rua, numero, complemento, referencia, senha, consentimento_lgpd: true }` |
| Cadastrar administrador (**só o chefe**, painel → aba Equipe) | `POST /api/administradores` | `{ nome, email, telefone, funcao, senha, nivel }` — `nivel`: `normal` ou `sub` |
| Listar equipe (só chefe) | `GET /api/admin/administradores` | — |
| Mudar nível / ativar-desativar (só chefe) | `PUT /api/admin/administradores/{id}` | `{ nivel, ativo }` (um ou os dois) |

- **Não existe mais palavra-chave nem cadastro público de administrador.** O administrador chefe é criado direto no banco (`insert_admin_teste.sql`) e é quem cadastra os demais.
- Níveis: **chefe** (tudo + equipe), **normal** (catálogo completo, orçamentos, mensagens), **sub** (inclui produtos e edita os dados, mas não muda preço, não remove/reativa produto nem remove modelo 3D, e não cadastra administrador → 403).
- No **login** não existe palavra-chave: o back-end descobre se é cliente ou administrador pelo e-mail e devolve `tipo`.
- Resposta do login: `{ sucesso, token, tipo, expira_em_segundos, usuario: { id, nome, email, funcao, nivel } }`.
  O token é guardado em `localStorage` e enviado nas rotas protegidas como `Authorization: Bearer <token>`.

## Regras do back-end que o front respeita
- Senha com no mínimo 8 caracteres.
- Cliente: endereço em campos separados (`cep`, `uf`, `cidade`, `bairro`, `rua`, `numero` obrigatórios; `complemento` e `referencia` opcionais) e aceite da LGPD (`consentimento_lgpd` precisa ser `true`).
- Administrador (cadastrado pelo chefe): `nome`, `email`, `telefone`, `funcao`, `senha` e `nivel` (`normal` ou `sub`).
- Erros: 400 (campos), 401 (senha), 403 (sem permissão para o nível / conta desativada), 404 (sem cadastro → abre a aba "Criar conta"), 409 (e-mail já cadastrado).

## Catálogo (`catalogo-modulos.html` + `js/catalogo.js`)
| Ação | Rota |
|---|---|
| Categorias do menu | `GET /api/categorias` |
| Lista, busca e filtros | `GET /api/produtos?q=&id_categoria=&preco_min=&preco_max=&ordenar=&pagina=&por_pagina=` |
| Detalhes do módulo | `GET /api/produtos/{id}` |

- `ordenar`: `categoria`, `nome`, `preco_asc`, `preco_desc`, `recentes`. `por_pagina` vai de 1 a 50 (a página usa 24).
- Sem `foto_url`, a página desenha o módulo em escala a partir de largura, altura e profundidade.
- `preco` 0 aparece como "Sob consulta". O filtro de preço só aparece quando há preço maior que zero no banco.

## Orçamento / carrinho (`orcamento.html` + `js/orcamento.js`)
| Ação | Rota | Corpo |
|---|---|---|
| Enviar orçamento novo | `POST /api/orcamentos` | `{ itens: [{ id_produto, quantidade }] }` |
| Salvar alterações de um orçamento enviado | `POST /api/orcamentos` | `{ id_orcamento, itens: [...] }` (substitui os itens) |
| Listar orçamentos do cliente | `GET /api/orcamentos` | (token de cliente) |

- O carrinho fica no navegador (`localStorage`, objeto `Carrinho` em `js/api.js`), porque a API não tem "adicionar item". Só vira orçamento ao enviar.
- Enviar exige login de **cliente**. Sem login, os itens continuam guardados e a página pede para entrar. Conta de administrador recebe aviso.
- O total mostrado antes de enviar é estimativa. O servidor recalcula com os preços atuais.
- Módulos com preço 0 aparecem como "Sob consulta" e não entram no total.
- Se um módulo ficou inativo (404 com `produtos_invalidos`), ele é removido do orçamento e o cliente é avisado.
- A listagem do cliente traz o `status` (`pendente`, `em_analise`, `respondido`, `concluido`, `cancelado`). O cliente só altera o orçamento enquanto está `pendente` (depois, a API responde 409).
- A API ainda não tem rota para apagar um orçamento.

## Perfil (`perfil.html` + `js/perfil.js`)
Serve cliente e administrador (o back-end separa pelo token).

| Ação | Rota | Corpo |
|---|---|---|
| Ver os dados | `GET /api/perfil` | (token) → `{ tipo, perfil }` |
| Alterar dados | `PUT /api/perfil` | só o que mudou. Cliente: `nome, email, telefone, cep, uf, cidade, bairro, rua, numero, complemento, referencia`. Admin: `nome, email, telefone, funcao` |
| Trocar a senha | `PUT /api/perfil/senha` | `{ senha_atual, nova_senha }` |
| Enviar mensagem à marcenaria (cliente) | `POST /api/contatos` | `{ assunto, mensagem }` |
| Ver as mensagens enviadas (cliente) | `GET /api/contatos` | (token) |

- Trocar o **e-mail** exige `senha_atual` no corpo (403 se estiver errada; 409 se o e-mail já é de outra conta). O e-mail do administrador também é o login dele.
- Depois de salvar, o nome no menu é atualizado (`Sessao`).

## Painel do administrador (`admin.html` + `js/admin.js`)
Só abre com token de administrador. Cliente ou visitante vê um aviso.

| Aba / ação | Rota |
|---|---|
| Listar produtos (inclui removidos) | `GET /api/admin/produtos?q=&id_categoria=&ativo=&ordenar=&pagina=` |
| Preço direto na tabela | `PUT /api/produtos/{id}` `{ preco }` |
| Novo produto (foto obrigatória, 3D opcional) | `POST /api/produtos` (`multipart/form-data`) |
| Editar produto (envia só os campos alterados) | `PUT /api/produtos/{id}` |
| Trocar foto | `POST /api/produtos/{id}/foto` (campo `foto`) |
| Enviar / remover modelo 3D | `POST` / `DELETE /api/produtos/{id}/modelo-3d` (campo `modelo_3d`) |
| Remover / reativar | `DELETE /api/produtos/{id}` / `PUT` `{ ativo: true }` |
| Orçamentos recebidos | `GET /api/admin/orcamentos?status=&pagina=` |
| Mudar situação do orçamento | `PUT /api/admin/orcamentos/{id}` `{ status }` |
| Mensagens dos clientes | `GET /api/admin/contatos?status=&pagina=` |
| Marcar mensagem | `PUT /api/admin/contatos/{id}` `{ status: nao_lida \| lida \| respondida }` |

- Os 214 produtos do `inserts_catalogo.sql` entram com preço 0 e sem foto: use o campo de preço da tabela para preencher.
- Os envios de arquivo usam `apiArquivo()` (em `js/api.js`), que não fixa o `Content-Type`.
- Remover pede um segundo clique em "Confirmar?".
- O número ao lado das abas mostra orçamentos pendentes e mensagens não lidas.

## Favoritos (`favoritos.html` + `js/favoritos.js`, coração no catálogo)
| Ação | Rota |
|---|---|
| Listar os favoritos | `GET /api/favoritos` |
| Favoritar | `POST /api/favoritos` `{ id_produto }` |
| Desfavoritar | `DELETE /api/favoritos/{id_produto}` |

- Só conta de **cliente** tem favoritos. Visitante e administrador, ao clicar no coração, recebem uma mensagem.
- O catálogo carrega os favoritos ao abrir (objeto `Favoritos` em `js/api.js`) e pinta o coração (♥) dos módulos já favoritados, nos cartões e na janela de detalhes.
- 409 (já favoritado) e 404 (já removido) são tratados como sucesso, para o coração nunca ficar fora de sincronia.
- Na página de favoritos dá para adicionar ao orçamento e remover. O link "Favoritos" aparece no menu para o cliente logado.

## Ainda sem tela no front
Nada pendente: todas as rotas da API têm tela.

## Avisos e confirmações (`js/api.js` → objeto `Aviso`)
- `Aviso.ok("...")`, `Aviso.erro("...")`, `Aviso.info("...")`: aviso visível no canto da tela (verde = sucesso, vermelho = erro). Aparece até por cima dos formulários abertos.
- `await Aviso.confirmar("Texto", { titulo, botao })`: janela de confirmação (devolve `true`/`false`). Usada em tudo que exclui ou desfaz: remover produto, remover modelo 3D, remover favorito, remover item/esvaziar orçamento, cancelar edição, cancelar orçamento (painel) e desativar administrador.
- Em páginas novas, basta carregar `js/api.js` antes do seu script.
- Logado, a tela inicial mostra só a mensagem "você já está cadastrado"; ao criar a conta o cliente já entra automaticamente.

## Pedido: status, pagamento e e-mail
- Status do pedido (orçamento): `pendente` → `em_analise` → `em_producao` → `produzido` → `em_transporte` → `entregue` (e `cancelado`). O administrador muda em `PUT /api/admin/orcamentos/{id}` com `{ status }`.
- Pagamento: `{ pagamento_forma: "nao_pago" | "a_vista" | "cartao_credito" | "debito", pagamento_parcelas: 1..12 }` (parcelas só no crédito). O administrador atualiza quando o cliente paga. O cliente vê `status` e `pagamento: { forma, parcelas, texto }` em `GET /api/orcamentos`.
- Só dá para o cliente editar o orçamento enquanto está `pendente`.
- **E-mail (Gmail):** quando o status ou o pagamento muda, ou quando o administrador responde uma mensagem, o cliente recebe e-mail. A resposta da API traz `email_enviado: true|false|null` e o painel mostra aviso (verde se enviou, vermelho se não enviou). Falha de e-mail nunca desfaz a alteração.
- Configurar: copie `backend/config/email.example.php` para `email.php` e preencha com a conta Gmail que envia + **senha de app** (verificação em duas etapas + https://myaccount.google.com/apppasswords). O `email.php` não vai para o GitHub.
- Botão **Ver em 3D** (favoritos): abre `URL_SITE_3D?produto=<id>&modelo=<código>`. O endereço do site 3D fica em `js/api.js` (constante `URL_SITE_3D`, hoje vazia: o botão avisa que ainda não está conectado).
