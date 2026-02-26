<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\AdminAuth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
    ]);
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:6,1');
});

Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    // Unified dashboard - single page for all operations
    Route::get('/dashboard', [DashboardController::class, 'unified'])->name('dashboard');
});

Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit')->middleware('throttle:6,1');

Route::middleware([AdminAuth::class])->group(function () {

    Route::get('/admin/dashboard', function () {
        return view('admin.dashboard');
    })->name('admin.dashboard');

    Route::prefix('telescope')->group(function () {
        Route::get('/{any?}', function () {
            abort(403);
        })->where('any', '.*');
    });
});

Route::get('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
