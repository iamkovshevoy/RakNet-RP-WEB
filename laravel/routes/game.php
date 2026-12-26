<?php

use App\Http\Controllers\Game\EmailCodeController;
use Illuminate\Support\Facades\Route;

// The address is written in the game: src/player/auth.inc
Route::get('/mail.php', EmailCodeController::class);
