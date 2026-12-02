# Backup do Domus

Este documento descreve como o backup funciona, quem faz o quê, como instalar
e como restaurar. A parte 1 é para a coordenação; as partes 2 a 5, para quem
cuida da TI.

---

## 1. Fluxo combinado com a instituição

**O que é copiado.** Cada backup é um único arquivo `.zip` com:

- o **banco de dados** inteiro (cadastros, fichas, visitas, acompanhamentos, usuários, auditoria);
- os **documentos digitalizados**, que são insubstituíveis: o papel original pode já ter sido devolvido;
- os **PDFs emitidos**, inclusive as versões antigas, que provam o que foi entregue à Vara numa data passada.

O arquivo é **protegido por senha** (criptografia AES-256). Sem a senha, ele não
pode ser aberto nem restaurado.

**Quem faz o quê**

| Quando | Quem | O quê |
| --- | --- | --- |
| Toda noite, às 23:00 | O sistema, sozinho | Gera um backup na pasta do servidor e guarda os 14 mais recentes. |
| Uma vez por semana | Responsável da coordenação | Copia o backup mais recente para o HD externo da vez, pela tela **Backup**. |
| Uma vez por mês | TI | Restaura um backup num banco de teste para confirmar que ele funciona (seção 4.1). |
| Uma vez, na instalação | TI e coordenação | Definem a senha e guardam a cópia dela em papel. |

**Cópia semanal, passo a passo** (o mesmo texto aparece na tela **Backup**):

1. Conecte ao seu computador o HD externo **da vez**. Os dois HDs se revezam a cada semana.
2. Na tela **Backup**, clique em **Baixar** no backup mais recente e salve o arquivo **dentro do HD**.
3. Clique em **Registrar cópia** e informe qual HD recebeu o arquivo (por exemplo, "HD 1").
4. Remova o HD com segurança, desconecte e guarde-o no local combinado, de preferência **fora do prédio**.
5. Só apague o arquivo do seu computador depois de ter certeza de que ele está no HD.

**Regras**

- **Dois HDs em revezamento.** Enquanto um está guardado fora do prédio, o outro recebe a cópia da semana. Se um falhar ou for perdido, o outro tem uma cópia de no máximo duas semanas.
- **Nunca deixar o HD conectado.** Um vírus de sequestro de dados ou uma descarga elétrica pode atingir o servidor e o HD ao mesmo tempo.
- **A senha fica em dois lugares.** Um é a configuração do servidor (`BACKUP_SENHA`). O outro é **papel, em envelope lacrado, guardado pela coordenação** fora do servidor. Sem a senha, nenhum backup pode ser restaurado, nem num servidor novo.
- **A tela avisa** quando o backup automático não roda há mais de um dia, quando a última cópia em HD tem mais de 7 dias e quando o espaço do servidor está acabando.

---

## 2. Instalação

### 2.1 Configuração (`.env`)

| Variável | Obrigatória | Padrão | Para quê |
| --- | --- | --- | --- |
| `BACKUP_SENHA` | **sim** | — | Senha dos arquivos. Sem ela, **nenhum backup é gerado**. Use uma senha longa (uma frase de 5 ou mais palavras). |
| `BACKUP_DIRETORIO` | não | `storage/app/backups` | Pasta do servidor onde os backups ficam. |
| `BACKUP_RETENCAO` | não | `14` | Quantos backups manter no servidor. |
| `BACKUP_HORARIO` | não | `23:00` | Horário do backup automático. |
| `BACKUP_FUSO` | não | `America/Sao_Paulo` | Fuso do horário acima e das datas exibidas. |
| `BACKUP_BIN_POSTGRES` | no Windows, se preciso | (PATH) | Pasta do `pg_dump`, ex.: `C:\Program Files\PostgreSQL\17\bin`. |
| `BACKUP_TEMPO_LIMITE` | não | `3600` | Segundos máximos para exportar ou restaurar o banco. |
| `BACKUP_DIAS_ALERTA_COPIA` | não | `7` | Dias sem cópia em HD até a tela avisar. |

Depois de configurar, rode as migrations (`php artisan migrate`) e faça um
backup manual para conferir:

```bash
php artisan backup:gerar
php artisan backup:verificar
```

**Espaço em disco.** Cada backup é completo. O espaço necessário é de cerca de
`tamanho do acervo × BACKUP_RETENCAO`. A tela de Backup mostra o espaço livre e
avisa quando ele não comporta mais dois backups.

**Backup pelo botão "Gerar agora".** O botão gera o backup dentro da própria
requisição. Para acervos grandes, o servidor web (Apache, Nginx, IIS) precisa
permitir requisições longas. A rotina noturna não tem essa limitação e é o
caminho principal.

### 2.2 Agendamento

O Laravel decide a hora do backup, mas alguém precisa chamá-lo **a cada
minuto**. Sem isso, o backup automático nunca roda, e a tela de Backup avisa.

**Windows (Agendador de Tarefas)**, num Prompt de Comando como administrador,
ajustando os caminhos:

```bat
schtasks /Create /TN "Domus - agendador" /SC MINUTE /MO 1 /RU SYSTEM ^
  /TR "\"C:\php\php.exe\" \"C:\domus\artisan\" schedule:run"
```

**Linux (cron)**, com `crontab -e` no usuário que roda o sistema:

```cron
* * * * * cd /var/www/domus && php artisan schedule:run >> /dev/null 2>&1
```

Para conferir: `php artisan schedule:list` mostra o próximo horário do
`backup:gerar --agendado`. Na manhã seguinte, a tela de Backup deve listar um
backup com origem **Automático**.

> O agendador usa o `.env` do servidor. A `BACKUP_SENHA` precisa estar nele,
> e não apenas definida num terminal.

---

## 3. Verificação

A verificação confere a senha, o manifesto, a impressão digital (SHA-256) de
cada arquivo e a leitura do banco pelo `pg_restore`. Ela **não altera nada**.

- **Pela tela:** botão **Verificar** na linha do backup.
- **Pelo terminal**, inclusive para uma cópia que está no HD externo:

```bash
php artisan backup:verificar                          # o mais recente do servidor
php artisan backup:verificar "E:\domus-backup-2026-11-30-230000-41.zip"
```

---

## 4. Restauração (TI)

O comando de restauração **nunca sobrescreve dados**. Ele só grava num banco
que não existe ou está vazio, e numa pasta vazia, e verifica o backup inteiro
antes de tocar em qualquer coisa.

### 4.1 Teste mensal

```bash
php artisan backup:restaurar "caminho\do\backup.zip"
```

Sem opções, ele cria o banco `domus_restaurado_<data>` e extrai os documentos
em `storage/app/restauracao/<data>/`. Confira se as contagens fazem sentido e
depois apague o banco e a pasta de teste.

### 4.2 Depois de uma perda (servidor novo)

1. Instale o sistema normalmente: código, `composer install`, `npm install` e `npm run build`. Crie o `.env` com a **mesma `BACKUP_SENHA`** do backup. **Não rode as migrations ainda**: o backup traz o esquema do banco.
2. Restaure o banco e os documentos:
   ```bash
   php artisan backup:restaurar "E:\domus-backup-....zip" --banco=lar_acolhimento_db --arquivos="C:\restauracao"
   ```
3. Mova as pastas `documentos` e `digitalizados` de `C:\restauracao` para `storage/app/`.
4. Confira o `DB_DATABASE` do `.env` e rode `php artisan migrate`. Isso aplica as alterações de banco feitas depois da data do backup, se o código for mais novo.
5. Entre no sistema e confira alguns acolhidos e documentos.

### 4.3 Sem o sistema

O `.zip` abre no **7-Zip** com a senha. O banco está em `banco/domus.dump` e
pode ser restaurado manualmente:

```bash
createdb -U postgres domus_manual
pg_restore --no-owner --no-privileges -U postgres -d domus_manual domus.dump
```

---

## 5. Notas técnicas

- **Formato do arquivo:** `manifesto.json` (data, última migration e SHA-256 de cada item), `banco/domus.dump` (`pg_dump --format=custom`) e `arquivos/<disco>/<caminho>`. Todas as entradas são cifradas com AES-256.
- **O `.env` não entra no backup**, porque guarda senhas do servidor. Guarde uma cópia dele separadamente, junto com a senha do backup. Nenhum dado do banco é cifrado com a `APP_KEY`, então a restauração não depende dela.
- **Interrupções:** o arquivo é escrito como `.parcial` e só recebe o nome final no fim. Se o processo morrer no meio, a execução seguinte marca o registro como "Falhou" e apaga o `.parcial` e a pasta temporária (que conteria o dump sem senha).
- **Uma execução por vez:** uma trava impede que a rotina noturna e um "Gerar agora" rodem juntos. Ela é liberada ao fim de toda execução, inclusive nas que falham. Se o processo for encerrado à força (servidor desligado no meio), a trava expira sozinha depois de `BACKUP_TEMPO_LIMITE` + 5 minutos. Para liberar antes, rode `php artisan cache:clear`.
- **Acesso:** a tela e todas as suas ações são exclusivas da coordenação ativa. A restrição vale na rota (`role:COORDENADOR`) e de novo no controller (Gate `gerenciar-backup`). Os comandos de terminal não pedem login: quem os executa é quem tem acesso ao servidor (TI).
- **Auditoria:** além do registro geral de toda requisição, cada ação gera um evento com detalhes (categoria `backup`):

  | Evento | Quando | Detalhes |
  | --- | --- | --- |
  | `backup_gerado` | Backup concluído (tela, noturno ou terminal) | nome, origem, tamanho |
  | `backup_baixado` | Download pela tela | nome |
  | `backup_copia_registrada` | Registro de cópia em HD | nome, HD informado e, se refeito, o registro anterior |
  | `backup_verificado` | Toda verificação, **inclusive as reprovadas** | nome, se está íntegro, problemas encontrados, contexto (verificação ou restauração) |
  | `backup_restaurado` | Restauração concluída | nome, banco e pasta de destino |

  Ações pela tela registram o coordenador; as do terminal e da rotina noturna ficam sem usuário (sistema).

### 5.1 Testes realizados antes da entrega

Contra PostgreSQL 17 e os arquivos reais, além dos testes automatizados em
`tests/Feature/BackupTest.php`:

| Cenário | Resultado esperado e obtido |
| --- | --- |
| Senha ausente | Backup recusado; alerta na tela; nada gravado |
| Senha errada ao verificar | Mensagem clara ("a senha configurada não é a deste backup") |
| Backup interrompido no meio | Próxima execução limpa `.parcial`, pasta temporária e registro preso |
| Duas execuções simultâneas | A segunda é recusada; a trava é liberada ao fim |
| `pg_dump` ausente ou com falha | Registro "Falhou" com a causa; nada deixado para trás |
| Pasta de backups em disco inexistente (HD desconectado) | Mensagem explicando; alerta na tela; a trava não fica presa |
| Variáveis vazias no `.env` (`BACKUP_DIRETORIO=`) | Valem os padrões, e não a pasta de onde o comando foi chamado |
| Arquivo corrompido, truncado ou que não é ZIP | Verificação acusa; restauração recusada antes de criar o banco |
| Conteúdo adulterado com a senha certa | O item adulterado é apontado |
| ZIP malicioso com `../` no caminho | Recusado na verificação; nada escrito, nenhum banco criado |
| Restaurar sobre banco em uso, pasta com arquivos ou nome de banco malicioso | Recusado, dados existentes intactos |
| Retenção | Mantém só os N mais recentes no servidor; histórico preservado |
| Restauração completa | PDFs idênticos byte a byte; contagens iguais em todas as tabelas de domínio |
| Acervo de 800 MB (320 arquivos) | Gerado em ~9 s e verificado em ~6 s, com limite de 128 MB de memória |
| Geração e verificação pela tela, no servidor web | Funcionam (ver a nota abaixo) |

> **Nota sobre o servidor web:** dentro de uma requisição web, o Laravel monta
> o ambiente dos processos filhos sem as variáveis do sistema operacional. No
> Windows, sem `SYSTEMROOT`, o `pg_dump` não conseguia nem conectar. As
> ferramentas agora recebem o ambiente real do sistema (ver
> `FerramentasPostgres::executar`). Na implantação, repita a geração pela tela
> no servidor de produção.
