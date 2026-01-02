<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ConfirmationController;

Route::get('/', [MapController::class, 'index'])->name('map');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/reports/live', [ReportController::class, 'live'])->name('reports.live');
    Route::resource('reports', ReportController::class);
    Route::post('/reports/{report}/confirm', [ConfirmationController::class, 'store'])->name('reports.confirm');
    Route::delete('/reports/{report}/confirm', [ConfirmationController::class, 'destroy'])->name('reports.unconfirm');
});

require __DIR__.'/auth.php';
