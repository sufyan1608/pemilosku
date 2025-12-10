<?php

use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\VoterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate']);
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    /** Voter Routes */
    Route::get('/', [VoterController::class, 'home'])->name('home');
    Route::get('/vote', [VoterController::class, 'vote'])->name('vote');
    Route::post('/vote', [VoterController::class, 'submit'])->name('submit');

    Route::get('/logout', [VoterController::class, 'logout'])->name('logout');
    Route::delete('/logout', [AuthController::class, 'logout'])->name('destroy');

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('/admin')->name('admin.')->group(function () {

        Route::get('/', [HomeController::class, 'index'])->name('dashboard');

        /** Settings CRUD */
        Route::resource('/settings', SettingController::class)->except('show');

        /** ✅ Toggle Route */
        Route::patch('/settings/toggle/{attribute}', [SettingController::class, 'toggle'])
            ->name('settings.toggle');

        /** Other Routes */
        Route::resource('/users', UserController::class)->except('show');
        Route::post('/users/import', [UserController::class, 'import'])->name('users.import');
        Route::resource('/candidates', CandidateController::class)->except('show');
        Route::get('/votes', [VoteController::class, 'index'])->name('votes.index');
    });
});
