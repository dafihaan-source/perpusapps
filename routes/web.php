<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use Inertia\Inertia;
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Halaman Utama / Welcome
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Halaman Dashboard (Memerlukan login & verifikasi)
// Sekarang dilayani oleh DashboardController. Nama route tetap 'dashboard'.
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Blok Rute Profil Pengguna
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Blok Rute Terproteksi Auth
Route::middleware(['auth'])->group(function () {
    // Route AJAX (JSON) HARUS ditulis DI ATAS Route::resource
    Route::get('books/search', [BookController::class, 'search'])
        ->name('books.search');
    Route::get('members/search', [MemberController::class, 'search'])
        ->name('members.search');
    Route::get('members/cek-nis', [MemberController::class, 'cekNis'])
        ->name('members.cek-nis');

    Route::resource('books', BookController::class);
    Route::resource('members', MemberController::class);
    Route::resource('loans', LoanController::class)->only(['index', 'create', 'store']);

    // Pengembalian buku (PATCH + route model binding)
    Route::patch('loans/{loan}/kembalikan', [LoanController::class, 'kembalikan'])
        ->name('loans.kembalikan');
});

// Memuat rute autentikasi bawaan Laravel Breeze (Login, Register, Logout, dll)
require __DIR__.'/auth.php';