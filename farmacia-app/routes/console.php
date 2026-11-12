<?php

use App\Services\AlertaService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('alertas:revisar', function (AlertaService $service): void {
    $service->revisar();
    $this->info('Revisión de alertas completada.');
})->purpose('Revisar el stock y los vencimientos');

Schedule::command('alertas:revisar')->daily()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
