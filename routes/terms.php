<?php

use App\Http\Controllers\Admin\TermsOfUseController as AdminTermsOfUseController;
use App\Http\Controllers\ProfileTermsController;
use App\Http\Controllers\TermsOfUseDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/termos-de-uso/ativo', [TermsOfUseDocumentController::class, 'active'])
    ->name('terms.active');

Route::get('/termos-de-uso/{term}/visualizar', [TermsOfUseDocumentController::class, 'view'])
    ->name('terms.view');

Route::get('/termos-de-uso/{term}/baixar', [TermsOfUseDocumentController::class, 'download'])
    ->name('terms.download');

Route::middleware('auth')->group(function (): void {
    Route::get('/meus-dados/termos', [ProfileTermsController::class, 'index'])
        ->name('profile.terms');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function (): void {
            Route::get('/termos-de-uso', [AdminTermsOfUseController::class, 'index'])
                ->name('terms.index');

            Route::post('/termos-de-uso', [AdminTermsOfUseController::class, 'store'])
                ->name('terms.store');

            Route::post('/termos-de-uso/{term}/ativar', [AdminTermsOfUseController::class, 'activate'])
                ->name('terms.activate');

            Route::delete('/termos-de-uso/{term}', [AdminTermsOfUseController::class, 'destroy'])
                ->name('terms.destroy');
        });
});
