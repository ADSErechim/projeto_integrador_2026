<?php

Schedule::command('app:expire-pending-transfers-command')->everyMinute()->withoutOverlapping(10);
Schedule::command('emails:process')->everyTenSeconds()->withoutOverlapping(30);
Schedule::command('maintenance:send-alerts')->dailyAt('08:00')->timezone('America/Sao_Paulo');
