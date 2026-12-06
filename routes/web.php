<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\DemoPaymentController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PublicChargeController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatementImportController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing.index')->name('landing');
Route::get('/health', HealthController::class)->name('health');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->name('login.store');
    Route::get('/criar-conta', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/criar-conta', [AuthController::class, 'register'])->name('register.store')->middleware('throttle:10,1');
    Route::get('/recuperar-acesso', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/recuperar-acesso', [AuthController::class, 'sendReset'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');
});

Route::post('/sair', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/cobrancas', [ChargeController::class, 'index'])->name('charges.index');
    Route::get('/cobrancas/nova', [ChargeController::class, 'create'])->name('charges.create');
    Route::post('/cobrancas', [ChargeController::class, 'store'])->name('charges.store');
    Route::get('/cobrancas/{charge}', [ChargeController::class, 'show'])->name('charges.show');
    Route::delete('/cobrancas/{charge}', [ChargeController::class, 'destroy'])->name('charges.destroy');
    Route::post('/cobrancas/{charge}/simular', [ChargeController::class, 'simulate'])->name('charges.simulate');
    Route::post('/cobrancas/{charge}/duplicar', [ChargeController::class, 'duplicate'])->name('charges.duplicate');

    Route::get('/conferencia', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::post('/conferencia/{event}/aceitar', [ReconciliationController::class, 'accept'])->name('reconciliation.accept');
    Route::get('/conciliacao/extrato', [StatementImportController::class, 'form'])->name('statement.form');
    Route::post('/conciliacao/extrato', [StatementImportController::class, 'preview'])->name('statement.preview')->middleware('throttle:20,1');
    Route::get('/conciliacao/extrato/previa', [StatementImportController::class, 'show'])->name('statement.show');
    Route::post('/conciliacao/extrato/aplicar', [StatementImportController::class, 'apply'])->name('statement.apply')->middleware('throttle:20,1');
    Route::get('/conciliacao/extrato/exemplo/{file}', [StatementImportController::class, 'example'])->name('statement.example');
    Route::get('/recebidos', [ReconciliationController::class, 'received'])->name('received');
    Route::get('/recebidos.csv', [ReconciliationController::class, 'exportCsv'])->name('received.csv');

    Route::get('/configuracoes', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/configuracoes', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/configuracoes/conta', [SettingsController::class, 'updateAccount'])->name('settings.account');
    Route::put('/configuracoes/senha', [SettingsController::class, 'updatePassword'])->name('settings.password')->middleware('throttle:6,1');
    Route::delete('/configuracoes/conta', [SettingsController::class, 'destroy'])->name('settings.destroy')->middleware('throttle:6,1');
    Route::post('/configuracoes/webhook', [SettingsController::class, 'rotateWebhook'])->name('settings.webhook');
});

Route::get('/p/{token}', [PublicChargeController::class, 'show'])->name('public.ficha');
Route::get('/p/{token}/recibo', [PublicChargeController::class, 'receipt'])->name('public.recibo');
Route::get('/p/{token}/recibo.pdf', [PublicChargeController::class, 'pdf'])->name('public.recibo.pdf');

Route::post('/webhooks/pix/{token}', [WebhookController::class, 'pix'])->name('webhooks.pix')->middleware('throttle:120,1');
Route::post('/demo/pago', DemoPaymentController::class)->name('demo.pago')->middleware('throttle:60,1');
