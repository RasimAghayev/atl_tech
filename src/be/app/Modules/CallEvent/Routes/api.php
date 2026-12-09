<?php

declare(strict_types=1);

use App\Modules\CallEvent\Http\Controllers\CallEventController;
use App\Modules\CallEvent\Http\Controllers\CallEventQueryController;
use App\Modules\CallEvent\Http\Middleware\VerifyApiToken;
use Illuminate\Support\Facades\Route;

Route::middleware([VerifyApiToken::class, 'throttle:60,1'])
    ->prefix('api/v1')
    ->group(function () {
        Route::post('call-events', [CallEventController::class, 'store'])
            ->name('call-events.store');

        Route::get('call-events', [CallEventQueryController::class, 'index'])
            ->name('call-events.index');

        Route::get('call-events/{call_id}', [CallEventQueryController::class, 'show'])
            ->name('call-events.show');

        Route::get('analytics/kpis', [CallEventQueryController::class, 'kpis'])
            ->name('analytics.kpis');
    });
