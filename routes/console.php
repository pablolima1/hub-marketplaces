<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Agendamentos (HostGator / cPanel)
|--------------------------------------------------------------------------
|
| Na hospedagem compartilhada não há Supervisor nem processos persistentes.
| Um único cron do cPanel roda `php artisan schedule:run` a cada minuto
| (veja docs/DEPLOY-HOSTGATOR.md), e o scheduler processa a fila (driver
| "database") até esvaziá-la, sem ficar rodando indefinidamente.
|
*/

Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->description('Processa a fila (jobs, e-mails em fila)');

// Limpeza semanal de jobs com falha antigos.
Schedule::command('queue:prune-failed --hours=168')->weekly();

// NF-e de entrada: o próprio serviço respeita o intervalo exigido pela SEFAZ entre consultas
// e continua de onde parou quando há muitas notas para ler.
Schedule::command('nfe:sincronizar')
    ->everyFifteenMinutes()
    ->withoutOverlapping(30)
    ->description('Busca NF-e de entrada na SEFAZ');
