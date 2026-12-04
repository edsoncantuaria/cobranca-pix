<?php

use App\Services\ChargeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('quita:expirar', function (ChargeService $service) {
    $this->info($service->expireOverdue().' cobrança(s) marcada(s) como vencida(s).');
})->purpose('Marca como vencidas as cobranças abertas com vencimento anterior a hoje');

Schedule::command('quita:expirar')->dailyAt('00:10');
