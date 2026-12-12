<?php

/*
|--------------------------------------------------------------------------
| Backup do sistema
|--------------------------------------------------------------------------
|
| O backup reúne num único arquivo ZIP, protegido por senha (AES-256):
|
|   - o banco de dados inteiro, exportado pelo pg_dump;
|   - os documentos digitalizados (disco "digitalizados") — a parte
|     insubstituível: o papel de origem pode já ter sido devolvido;
|   - os PDFs emitidos (disco "documentos"), inclusive as versões antigas,
|     que provam o que foi entregue à Vara numa data passada.
|
| Fluxo combinado com a coordenação: o sistema gera um backup toda noite
| numa pasta do servidor, e uma vez por semana um responsável baixa o mais
| recente pela tela "Backup" direto para um HD externo, que fica guardado
| fora do servidor. Ver docs/BACKUP.md.
|
*/

// Todas as variáveis usam "?:" e não o padrão do env(): uma linha vazia no
// .env ("BACKUP_DIRETORIO=") chega como texto vazio, e o padrão não se
// aplicaria — o backup iria parar na pasta de onde o comando foi chamado.
return [
    /*
    | Pasta do servidor onde os backups são gravados. Fora de public/ e fora
    | dos discos que entram no backup — senão cada backup conteria os
    | anteriores. A pasta padrão já é ignorada pelo git.
    */
    'diretorio' => env('BACKUP_DIRETORIO') ?: storage_path('app/backups'),

    /*
    | Senha do arquivo. OBRIGATÓRIA: sem ela o backup não é gerado, para que
    | nunca exista uma cópia aberta dos dados das crianças num HD que pode
    | ser perdido. Uma cópia da senha deve ficar guardada pela coordenação,
    | fora do servidor: sem ela, nenhum backup pode ser restaurado.
    */
    'senha' => env('BACKUP_SENHA'),

    // Quantos backups manter na pasta do servidor; os mais antigos são
    // apagados depois de cada backup concluído. As cópias no HD externo
    // não são afetadas.
    'retencao' => (int) (env('BACKUP_RETENCAO') ?: 14),

    /*
    | Horário do backup automático e fuso em que ele é lido. O fuso é próprio
    | porque a aplicação roda em UTC: um "23:00" em UTC dispararia às 20:00 de
    | Brasília, com a equipe ainda usando o sistema. O mesmo fuso nomeia os
    | arquivos e exibe as datas na tela de Backup.
    */
    'horario' => env('BACKUP_HORARIO') ?: '23:00',
    'fuso' => env('BACKUP_FUSO') ?: 'America/Sao_Paulo',

    // A tela avisa quando a última cópia no HD externo passa deste prazo.
    'dias_alerta_copia' => (int) (env('BACKUP_DIAS_ALERTA_COPIA') ?: 7),

    // Discos de config/filesystems.php que entram no backup.
    'discos' => ['digitalizados', 'documentos'],

    /*
    | Ferramentas do PostgreSQL. Por padrão, procuradas no PATH; no Windows,
    | se não estiverem, informar a pasta bin da instalação, por exemplo
    | "C:\Program Files\PostgreSQL\17\bin".
    */
    'bin_postgres' => env('BACKUP_BIN_POSTGRES') ?: null,

    // Tempo máximo, em segundos, para exportar ou restaurar o banco.
    'tempo_limite' => (int) (env('BACKUP_TEMPO_LIMITE') ?: 3600),
];
