<?php

use App\Http\Controllers\Payments\NotificationController;
use Illuminate\Support\Facades\Route;

// Called by the payment systems, not by our pages: without sessions, cookies and the check of our token.
// A session here would replace the session of the player who comes back from the payment system.
Route::controller(NotificationController::class)->group(function () {
    Route::match(['get', 'post'], '/payment/{page?}', 'robokassa')->whereIn('page', ['index.php', 'result.php', '1', '2', '3']);
    Route::get('/payments', 'unitpay');
    Route::get('/payments/index.php', 'unitpay');
    Route::match(['get', 'post'], '/payments/success.php', 'unitpaySuccess');
    Route::match(['get', 'post'], '/payments/fail.php', 'unitpayFail');
});
