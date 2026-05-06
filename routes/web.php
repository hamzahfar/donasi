<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WelcomeController;

// 1. Public Routes
Route::get('/', [WelcomeController::class, 'index'])->name('home');

Route::get('/user/{id}', [ProfileController::class, 'show'])->name('profile.show');

// Nanti tambahkan route katalog, detail item, event publik di sini

// 2. Auth Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar'])->name('profile.avatar.upload');

    // Manajemen Item Donatur
    Route::resource('items', \App\Http\Controllers\ItemController::class)->except(['show']);
    Route::patch('/items/{slug}/status', [\App\Http\Controllers\ItemController::class, 'updateStatus'])->name('items.update-status');

    // Manajemen Klaim oleh Donatur
    Route::patch('/claims/{claim}/approve', [\App\Http\Controllers\ClaimController::class, 'approve'])->name('claims.approve');
    Route::patch('/claims/{claim}/reject', [\App\Http\Controllers\ClaimController::class, 'reject'])->name('claims.reject');
    Route::patch('/claims/{claim}/complete', [\App\Http\Controllers\ClaimController::class, 'complete'])->name('claims.complete');

    // Pengajuan Klaim oleh Penerima
    Route::post('/claims/{item}', [\App\Http\Controllers\RecipientClaimController::class, 'store'])->name('claims.store');
    
    // Dashboard Penerima (Riwayat Klaim)
    Route::get('/recipient/dashboard', [\App\Http\Controllers\RecipientController::class, 'dashboard'])->name('recipient.dashboard');

    // Ulasan
    Route::get('/reviews/create/{claim}', [\App\Http\Controllers\ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/reviews/{claim}', [\App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
});

// Route publik detail item (harus di luar middleware auth jika bisa dilihat publik)
Route::get('/items/{slug}', [\App\Http\Controllers\ItemController::class, 'show'])->name('items.show');

// Route Katalog
Route::get('/katalog', [\App\Http\Controllers\CatalogController::class, 'index'])->name('catalog.index');

// Route Events Publik
Route::get('/events', [\App\Http\Controllers\EventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [\App\Http\Controllers\EventController::class, 'show'])->name('events.show');

// 3. Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Nanti tambahkan manajemen konten di sini
    Route::get('/dashboard', function () {
        return view('admin.dashboard'); // placeholder
    })->name('dashboard');
});

// Route Event Admin (menggunakan middleware auth biasa untuk sementara karena belum ada seeder admin)
// Idealnya ini dimasukkan ke dalam group admin di atas
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/events/create', [\App\Http\Controllers\EventController::class, 'create'])->name('events.create');
    Route::post('/admin/events', [\App\Http\Controllers\EventController::class, 'store'])->name('events.store');
    Route::get('/admin/events/{slug}/edit', [\App\Http\Controllers\EventController::class, 'edit'])->name('events.edit');
    Route::put('/admin/events/{slug}', [\App\Http\Controllers\EventController::class, 'update'])->name('events.update');
    Route::delete('/admin/events/{slug}', [\App\Http\Controllers\EventController::class, 'destroy'])->name('events.destroy');
});

require __DIR__.'/auth.php';
