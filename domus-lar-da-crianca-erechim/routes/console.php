<?php

use Illuminate\Support\Facades\Schedule;

// Backup noturno. Só roda se o agendador do Laravel for chamado a cada
// minuto pelo sistema operacional (Agendador de Tarefas do Windows ou cron
// no Linux) — ver docs/BACKUP.md. A tela de Backup avisa quando a rotina
// deixou de rodar.
Schedule::command('backup:gerar --agendado')
    ->timezone(config('backup.fuso', 'America/Sao_Paulo'))
    ->dailyAt(config('backup.horario', '23:00'))
    ->withoutOverlapping();
