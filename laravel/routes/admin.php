<?php

use App\Http\Controllers\Admin\BanController;
use App\Http\Controllers\Admin\BiographyController;
use App\Http\Controllers\Admin\DeletionController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

/*
 * The panel, the host ADMIN_HOST. The middleware "admin:section" lets in only administrators
 * whose level opens this section: the levels are in config/raknet.php, "sections".
 */

// The login, the only pages without "admin"
Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'password')->name('login');
    Route::post('/login', 'checkPassword');
    Route::get('/login/code', 'codes')->name('login.codes');
    Route::post('/login/code', 'checkCodes');
    Route::post('/logout', 'logout')->name('logout');
});

Route::get('/', HomeController::class)->middleware('admin:index')->name('home');

// The history of bans
Route::controller(BanController::class)->middleware('admin:getban')->group(function () {
    Route::get('/getban/my', 'my')->name('bans.my');
    Route::get('/getban/all/{nick?}/{page?}', 'all')->whereNumber('page')->name('bans.all');
});

// The check of biographies
Route::controller(BiographyController::class)->middleware('admin:bio')->group(function () {
    Route::get('/bio', 'index')->name('bio');
    Route::get('/bio/edit/{id}/{rest?}', 'edit')->whereNumber('id')->name('bio.edit');
    Route::post('/bio/edit/{id}', 'review')->whereNumber('id')->name('bio.review');
});

// Players
Route::controller(UserController::class)->middleware('admin:user')->group(function () {
    Route::get('/user/view', 'index')->name('users');
    Route::post('/user/search', 'search')->name('users.search');
    Route::get('/user/view/{id}', 'show')->whereNumber('id')->name('users.show');
});

// Lists of property
Route::get('/getinfo/{section}', PropertyController::class)->middleware('admin:getinfo')->whereIn('section', ['biz', 'azs', 'house'])->name('property');

// The map is a frame inside of the page above, so it has to have the same address
Route::get('/map/{section}', MapController::class)->middleware('admin:getinfo')->whereIn('section', ['biz', 'azs', 'house'])->name('map');

// The deletion of accounts. The search is sent by POST, so the text does not stay in the address.
Route::controller(DeletionController::class)->middleware('admin:param')->group(function () {
    Route::match(['get', 'post'], '/param/del', 'index')->name('deletion');
    Route::get('/param/del/{id}', 'show')->whereNumber('id')->name('deletion.show');
    Route::post('/param/del/{id}', 'destroy')->whereNumber('id');
});
