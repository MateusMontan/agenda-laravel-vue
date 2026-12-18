<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ServicoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('agenda', [AgendaController::class, 'store'])->name('agenda.store');
    Route::put('agenda/{agendamento}', [AgendaController::class, 'update'])->name('agenda.update');
    Route::patch('agenda/{agendamento}/status', [AgendaController::class, 'status'])->name('agenda.status');

    Route::resource('clientes', ClienteController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('servicos', ServicoController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['servicos' => 'servico']);
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
