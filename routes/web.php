<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/schedules/{schedule}/seats', [BookingController::class, 'seats'])->middleware('throttle:60,1')->name('schedules.seats');
Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/my-bookings', [BookingController::class, 'history'])->middleware('auth')->name('bookings.history');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');

Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => view('admin.index'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/stats', [ResourceController::class, 'stats'])->name('stats');
    Route::get('/data/{resource}', [ResourceController::class, 'index'])->name('data.index');
    Route::post('/data/{resource}', [ResourceController::class, 'store'])->name('data.store');
    Route::put('/data/{resource}/{id}', [ResourceController::class, 'update'])->name('data.update');
    Route::delete('/data/{resource}/{id}', [ResourceController::class, 'destroy'])->name('data.destroy');
});
