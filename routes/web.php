<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ConfirmationController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\Admin\ReportModerationController;
use App\Http\Controllers\GeocodeController;





Route::get('/', [MapController::class, 'index'])->name('map');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth','admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reports/pending', [ReportModerationController::class, 'pending'])->name('reports.pending');
    Route::post('/reports/{report}/approve', [ReportModerationController::class, 'approve'])->name('reports.approve');
    Route::post('/reports/{report}/resolve', [ReportModerationController::class, 'resolve'])->name('reports.resolve');
});
Route::get('/geocode', [GeocodeController::class, 'search'])
    ->middleware('throttle:30,1')
    ->name('geocode');


Route::middleware('auth')->group(function () {
    Route::get('/reports/heat', [ReportController::class, 'heat'])->name('reports.heat');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/reports/live', [ReportController::class, 'live'])->name('reports.live');
    Route::resource('reports', ReportController::class);
    Route::post('/reports/{report}/confirm', [ConfirmationController::class, 'store'])->name('reports.confirm');
    Route::delete('/reports/{report}/confirm', [ConfirmationController::class, 'destroy'])->name('reports.unconfirm');
    Route::get('/routes/best', [RouteController::class, 'best'])->name('routes.best');


});

require __DIR__.'/auth.php';
