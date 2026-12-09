<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use TruePos\Http\Controllers\ThreeDSecureController;
use TruePos\Http\Middleware\VerifyThreeDSecureCallback;

// Bankanın POST'ladığı callback: oturumsuz, CSRF'siz. Sağlayıcı alanlarından sipariş
// bulunamıyorsa callback URL'ine gateway adı eklenebilir:
// route('truepos.threed.callback', ['gateway' => 'iyzico']).
Route::post(
    rtrim((string) config('truepos.threed_callback_route', '/truepos/3d/callback'), '/').'/{gateway?}',
    [ThreeDSecureController::class, 'callback']
)
    ->name('truepos.threed.callback')
    ->withoutMiddleware([
        ValidateCsrfToken::class,
        VerifyCsrfToken::class,
    ])
    ->middleware(VerifyThreeDSecureCallback::class);

// Callback'in yönlendirdiği sonuç rotası: `web` grubunda, sonucu oturuma flash'lar.
Route::get(
    rtrim((string) config('truepos.threed_result_route', '/truepos/3d/result'), '/').'/{token}',
    [ThreeDSecureController::class, 'result']
)
    ->name('truepos.threed.result')
    ->where('token', '[a-f0-9]{40}')
    ->middleware(config('truepos.threed_result_middleware', ['web']));
