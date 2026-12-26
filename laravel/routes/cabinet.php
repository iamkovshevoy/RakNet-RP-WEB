<?php

use App\Http\Controllers\Cabinet\AuctionController;
use App\Http\Controllers\Cabinet\BiographyController;
use App\Http\Controllers\Cabinet\CodeController;
use App\Http\Controllers\Cabinet\CodeResetController;
use App\Http\Controllers\Cabinet\FriendController;
use App\Http\Controllers\Cabinet\HomeController;
use App\Http\Controllers\Cabinet\LoginController;
use App\Http\Controllers\Cabinet\MonitorController;
use App\Http\Controllers\Cabinet\PaymentController;
use App\Http\Controllers\Cabinet\ProfileController;
use App\Http\Controllers\Cabinet\SearchController;
use App\Http\Controllers\Cabinet\SettingsController;
use App\Http\Controllers\Cabinet\ShopController;
use App\Http\Controllers\Cabinet\TopController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'password')->name('login');
    Route::post('/login', 'checkPassword');
    Route::get('/login/code', 'code')->name('login.code');
    Route::post('/login/code', 'checkCode');
    Route::post('/logout', 'logout')->name('logout');
});

Route::controller(CodeResetController::class)->group(function () {
    Route::get('/forgot', 'form')->name('forgot');
    Route::post('/forgot', 'send');
    Route::get('/confirm/{key}', 'confirm')->name('confirm');
});

Route::controller(SettingsController::class)->middleware('player')->group(function () {
    Route::get('/settings', 'index')->name('settings');
    Route::post('/settings/password', 'password')->name('settings.password');
    Route::post('/settings/code/on', 'enableCode')->name('settings.code.on');
    Route::post('/settings/code/off', 'disableCode')->name('settings.code.off');
    Route::post('/settings/privacy', 'privacy')->name('settings.privacy');
});

Route::controller(PaymentController::class)->middleware('player')->group(function () {
    Route::get('/pay', 'index')->name('pay');
    Route::post('/pay/robokassa', 'robokassa')->name('pay.robokassa');
    Route::post('/pay/unitpay', 'unitpay')->name('pay.unitpay');
});

Route::controller(ShopController::class)->middleware('player')->group(function () {
    Route::get('/shop', 'index')->name('shop');
    Route::post('/shop/car', 'car')->name('shop.car');
    Route::post('/shop/number', 'number')->name('shop.number');
    Route::post('/shop/number/check', 'checkNumber')->name('shop.number.check');
    Route::post('/shop/name', 'name')->name('shop.name');
});

Route::controller(CodeController::class)->middleware('player')->group(function () {
    Route::get('/codes', 'index')->name('codes');
    Route::post('/codes/activate', 'activate')->name('codes.activate');
    Route::post('/codes/give', 'give')->name('codes.give');
});

Route::controller(AuctionController::class)->middleware('player')->prefix('/auction')->name('auction.')->group(function () {
    Route::get('/auto', 'index')->name('index');
    Route::get('/my', 'own')->name('own');
    Route::post('/open', 'open')->name('open');
    Route::post('/bid', 'bid')->name('bid');
    Route::post('/withdraw', 'withdraw')->name('withdraw');
    Route::post('/sell', 'sell')->name('sell');
});

Route::get('/', HomeController::class)->name('home');
Route::redirect('/index', '/');

Route::controller(ProfileController::class)->group(function () {
    Route::get('/user', 'own')->middleware('player')->name('profile');
    Route::get('/user/view', 'own')->middleware('player');
    Route::get('/user/view/{id}', 'show')->whereNumber('id')->name('profile.show');
});

Route::controller(FriendController::class)->middleware('player')->group(function () {
    Route::get('/friends', 'index')->name('friends');
    Route::post('/friends/search', 'search')->name('friends.search');
});

Route::get('/search', SearchController::class)->name('search');

Route::controller(BiographyController::class)->group(function () {
    Route::get('/bio', 'index')->name('bio');
    Route::get('/bio/view/{id}', 'show')->whereNumber('id')->name('bio.show');
    Route::post('/bio/like/{id}', 'like')->middleware('player')->whereNumber('id')->name('bio.like');
});

Route::controller(TopController::class)->group(function () {
    Route::get('/top/rich', 'rich')->name('top.rich');
    Route::get('/top/level', 'level')->name('top.level');
});

Route::redirect('/info', '/info/start');
Route::view('/info/start', 'cabinet.start')->name('start');
Route::get('/info/online', [MonitorController::class, 'online'])->name('online');
// The addresses of the old site
Route::get('/info/{page}', [MonitorController::class, 'map'])->whereIn('page', array_keys(MonitorController::MAPS))->name('monitor');
Route::get('/map/{section}', MapController::class)->whereIn('section', array_values(MonitorController::MAPS))->name('map');
