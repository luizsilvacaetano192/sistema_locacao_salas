<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ContractTemplateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoorAccessController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\TermController as AdminTermController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingCompletionController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\PaymentReturnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TermDocumentController;
use App\Http\Controllers\TermsController;
use App\Http\Controllers\Webhooks\InfinitePayWebhookController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/salas');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', [SessionController::class, 'create'])->name('login');
    Route::post('/entrar', [SessionController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('login.store');

    Route::get('/cadastro', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/cadastro', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('register.store');
});

Route::get('/termos-de-uso/{term}/visualizar', [TermDocumentController::class, 'view'])
    ->name('terms.view');
Route::get('/termos-de-uso/{term}/baixar', [TermDocumentController::class, 'download'])
    ->name('terms.download');

Route::get('/salas', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/salas/{room}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/salas/{room}/disponibilidade', AvailabilityController::class)
    ->middleware('throttle:booking')
    ->name('rooms.availability');

Route::middleware('auth')->group(function (): void {
    Route::post('/sair', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/minhas-locacoes', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/locacoes/nova', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/locacoes', [BookingController::class, 'store'])
        ->middleware('throttle:booking')
        ->name('bookings.store');
    Route::get('/locacoes/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/locacoes/{booking}/cancelar', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');
    Route::post(
        '/locacoes/{booking}/ocorrencias/{occurrence}/finalizar',
        [BookingCompletionController::class, 'store'],
    )->name('bookings.occurrences.complete');
    Route::get('/pagamentos/retorno/{booking}', PaymentReturnController::class)
        ->name('payments.return');

    Route::get('/contratos/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::get('/contratos/{contract}/baixar', [ContractController::class, 'download'])
        ->name('contracts.download');
    Route::get('/contratos/{contract}/baixar-assinado', [ContractController::class, 'downloadSigned'])
        ->name('contracts.download-signed');
    Route::post('/contratos/{contract}/assinado', [ContractController::class, 'uploadSigned'])
        ->name('contracts.upload-signed');

    Route::get('/meus-dados', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/meus-dados', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/termos-e-condicoes', [TermsController::class, 'index'])->name('terms.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('salas', AdminRoomController::class)
            ->parameters(['salas' => 'room'])
            ->names('rooms');
        Route::delete('/salas/{room}/fotos/{photo}', [AdminRoomController::class, 'destroyPhoto'])
            ->name('rooms.photos.destroy');
        Route::post('/salas/{room}/fotos/{photo}/capa', [AdminRoomController::class, 'setCover'])
            ->name('rooms.photos.cover');

        Route::get('/senhas-das-portas', [DoorAccessController::class, 'index'])
            ->name('door-access.index');
        Route::put('/senhas-das-portas/{room}', [DoorAccessController::class, 'update'])
            ->name('door-access.update');

        Route::get('/termos-de-uso', [AdminTermController::class, 'index'])->name('terms.index');
        Route::post('/termos-de-uso', [AdminTermController::class, 'store'])->name('terms.store');
        Route::post('/termos-de-uso/{term}/ativar', [AdminTermController::class, 'activate'])
            ->name('terms.activate');
        Route::delete('/termos-de-uso/{term}', [AdminTermController::class, 'destroy'])
            ->name('terms.destroy');

        Route::get('/locacoes', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/locacoes/{booking}', [AdminBookingController::class, 'show'])
            ->name('bookings.show');

        Route::get('/modelos-de-contrato', [ContractTemplateController::class, 'index'])
            ->name('contract-templates.index');
        Route::post('/modelos-de-contrato', [ContractTemplateController::class, 'store'])
            ->name('contract-templates.store');
        Route::post(
            '/modelos-de-contrato/{contractTemplate}/ativar',
            [ContractTemplateController::class, 'activate'],
        )->name('contract-templates.activate');
        Route::delete(
            '/modelos-de-contrato/{contractTemplate}',
            [ContractTemplateController::class, 'destroy'],
        )->name('contract-templates.destroy');
    });

Route::prefix('webhooks')
    ->name('webhooks.')
    ->middleware('throttle:webhooks')
    ->group(function (): void {
        Route::post('/infinitepay', InfinitePayWebhookController::class)->name('infinitepay');
        Route::get('/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('whatsapp.verify');
        Route::post('/whatsapp', [WhatsAppWebhookController::class, 'receive'])->name('whatsapp.receive');
    });
