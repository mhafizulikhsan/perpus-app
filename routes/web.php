<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController; // baris baru: memanggil MemberController
use Inertia\Inertia;

Route::get('/', [HomeController::class, 'index']);

Route::get('/tentang', [HomeController::class, 'tentang']);

Route::get('/kontak', [HomeController::class, 'kontak']);

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth'])->group(function () {
    // route bawaan lain (seperti /profile atau /dashboard) biarkan di tempatnya

    Route::resource('books', BookController::class);
    Route::resource('members', MemberController::class);
});

require __DIR__.'/auth.php';