<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('privacy', [PrivacyController::class, 'show'])->name('privacy.show');
    Route::post('privacy', [PrivacyController::class, 'accept'])->name('privacy.accept');
});

Route::middleware(['auth', 'active', 'privacy'])->group(function () {
    Route::redirect('/', '/jobs')->name('home');

    Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('jobs/create', [JobController::class, 'create'])->name('jobs.create');
    Route::post('jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::get('jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
    Route::post('jobs/{job}/orders', [JobOrderController::class, 'store'])->name('jobs.orders.store');
    Route::put('jobs/{job}/orders/{order}', [JobOrderController::class, 'update'])->name('jobs.orders.update');
    Route::delete('jobs/{job}/orders/{order}', [JobOrderController::class, 'destroy'])->name('jobs.orders.destroy');
    Route::post('jobs/{job}/assign', [JobController::class, 'assign'])->name('jobs.assign');
    Route::post('jobs/{job}/files', [JobController::class, 'addFiles'])->name('jobs.files.store');
    Route::post('jobs/{job}/accept', [JobController::class, 'accept'])->name('jobs.accept');
    Route::post('jobs/{job}/decline', [JobController::class, 'decline'])->name('jobs.decline');
    Route::post('jobs/{job}/review', [JobController::class, 'submitReview'])->name('jobs.review');
    Route::post('jobs/{job}/send-back', [JobController::class, 'sendBack'])->name('jobs.send-back');
    Route::post('jobs/{job}/close', [JobController::class, 'close'])->name('jobs.close');

    Route::get('files/{file}', [FileController::class, 'download'])->name('files.download');

    Route::middleware('throttle:uploads')->group(function () {
        Route::post('uploads', [UploadController::class, 'start'])->name('uploads.start');
        Route::get('uploads/{upload}', [UploadController::class, 'status'])->name('uploads.status');
        Route::post('uploads/{upload}/chunks/{index}', [UploadController::class, 'chunk'])->whereNumber('index')->name('uploads.chunk');
    });

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::post('users/import', [UserController::class, 'import'])->name('users.import');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/invite', [UserController::class, 'invite'])->name('users.invite');
        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
    });
});
