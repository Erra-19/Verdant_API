<?php

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/admin'));

// Admin auth (no middleware — public login page)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login',  [AdminController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminController::class, 'login'])->name('login.post');
    Route::post('logout',[AdminController::class, 'logout'])->name('logout');

    // Protected admin area
    Route::middleware('admin')->group(function () {
        Route::get('/',                             [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('users',                         [AdminController::class, 'users'])->name('users');
        Route::get('users/{user}',                  [AdminController::class, 'showUser'])->name('users.show');
        Route::post('users/{user}/xp',              [AdminController::class, 'adjustXp'])->name('users.xp');
        Route::post('users/{user}/ban',             [AdminController::class, 'banUser'])->name('users.ban');
        Route::get('quests',                        [AdminController::class, 'quests'])->name('quests');
        Route::post('quests/{quest}/remove',        [AdminController::class, 'removeQuest'])->name('quests.remove');
        Route::get('treasury',                      [AdminController::class, 'treasury'])->name('treasury');
    });
});
