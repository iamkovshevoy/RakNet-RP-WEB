<?php

use App\Http\Middleware\ReadPlayer;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequirePlayer;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(using: function (): void {
        Route::middleware('web')->domain(config('raknet.admin_host'))->group(base_path('routes/admin.php'));
        Route::domain(config('raknet.letter_host'))->group(base_path('routes/game.php'));
        Route::domain(config('raknet.ucp_host'))->group(base_path('routes/payments.php'));
        Route::middleware(['web', ReadPlayer::class])->domain(config('raknet.ucp_host'))->name('cabinet.')->group(base_path('routes/cabinet.php'));
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
        // The signature of a notification covers the values exactly as they were sent
        $notification = fn (Request $request) => $request->is('payment', 'payment/*', 'payments', 'payments/*');
        $middleware->trimStrings(except: [$notification]);
        $middleware->convertEmptyStringsToNull(except: [$notification]);
        $middleware->alias(['admin' => RequireAdmin::class, 'player' => RequirePlayer::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'code', 'letter', 'oldpassword', 'newpassword', 'newpasswordtwo', 'offcode']);
    })->create();
