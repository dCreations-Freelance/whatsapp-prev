<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LogViewerController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/panel', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/clientes', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clientes/crear', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clientes', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clientes/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::get('/clientes/{client}/editar', [ClientController::class, 'edit'])->name('clients.edit');
    Route::patch('/clientes/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/clientes/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    Route::patch('/clientes/{client}/alternar-activo', [ClientController::class, 'toggleActive'])->name('clients.toggle-active');

    Route::get('/importar', [ImportController::class, 'show'])->name('import.index');
    Route::post('/importar/vista-previa', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/importar/confirmar', [ImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/importar/descargar/{type}', [ImportController::class, 'download'])->name('import.download');
    Route::post('/importar/generar', [ImportController::class, 'generate'])->name('import.generate');
    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pedidos/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::patch('/pedidos/{order}/aprobar', [OrderController::class, 'approve'])->name('orders.approve');
    Route::patch('/pedidos/{order}/marcar-dudoso', [OrderController::class, 'markDoubtful'])->name('orders.mark-doubtful');
    Route::patch('/pedidos/{order}/descartar', [OrderController::class, 'discard'])->name('orders.discard');
    Route::get('/mensajes', [MessageController::class, 'index'])->name('messages.index');

    Route::get('/buscar', [SearchController::class, 'index'])->name('search.index');

    Route::get('/registros', [LogViewerController::class, 'index'])->name('logs.index');

    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/crear', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
    Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::patch('/usuarios/{user}/alternar-activo', [UserController::class, 'toggleActive'])->name('users.toggle-active');

    Route::get('/configuracion', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/configuracion/recordatorios', [SettingsController::class, 'updateReminders'])->name('settings.reminders.update');
    Route::patch('/configuracion/mensajeria', [SettingsController::class, 'updateMessaging'])->name('settings.messaging.update');
    Route::patch('/configuracion/ia', [SettingsController::class, 'updateAI'])->name('settings.ai.update');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/webhooks.php';

require __DIR__.'/auth.php';
