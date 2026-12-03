<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DailyRecordController;
use App\Http\Controllers\RecordExportController;
use App\Http\Controllers\SkincareItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect(AuthenticatedSessionController::homeUrl())
        : redirect()->route('login');
});

// ログインした本人の健康記録
Route::middleware('auth')->group(function () {
    Route::get('records/export', [RecordExportController::class, 'create'])->name('records.export');
    Route::post('records/export', [RecordExportController::class, 'download'])->name('records.export.download');

    Route::resource('daily-records', DailyRecordController::class)
        ->parameters(['daily-records' => 'dailyRecord'])
        ->whereNumber('dailyRecord');
    Route::post('daily-records/{dailyRecord}/meals', [DailyRecordController::class, 'storeMeal'])
        ->whereNumber('dailyRecord')
        ->name('daily-records.meals.store');
    Route::delete('daily-records/{dailyRecord}/meals/{meal}', [DailyRecordController::class, 'destroyMeal'])
        ->whereNumber('dailyRecord')
        ->whereNumber('meal')
        ->name('daily-records.meals.destroy');
    Route::get('daily-records/{dailyRecord}/skincare/create', [DailyRecordController::class, 'createSkincare'])
        ->whereNumber('dailyRecord')
        ->name('daily-records.skincare.create');
    Route::post('daily-records/{dailyRecord}/skincare', [DailyRecordController::class, 'storeSkincare'])
        ->whereNumber('dailyRecord')
        ->name('daily-records.skincare.store');
    Route::get('daily-records/{dailyRecord}/skincare/{skincareLog}/edit', [DailyRecordController::class, 'editSkincare'])
        ->whereNumber('dailyRecord')
        ->whereNumber('skincareLog')
        ->name('daily-records.skincare.edit');
    Route::put('daily-records/{dailyRecord}/skincare/{skincareLog}', [DailyRecordController::class, 'updateSkincare'])
        ->whereNumber('dailyRecord')
        ->whereNumber('skincareLog')
        ->name('daily-records.skincare.update');
    Route::delete('daily-records/{dailyRecord}/skincare/{skincareLog}', [DailyRecordController::class, 'destroySkincare'])
        ->whereNumber('dailyRecord')
        ->whereNumber('skincareLog')
        ->name('daily-records.skincare.destroy');

    Route::get('skincare-items', [SkincareItemController::class, 'index'])->name('skincare-items.index');
    Route::get('skincare-items/create', [SkincareItemController::class, 'create'])->name('skincare-items.create');
    Route::post('skincare-items', [SkincareItemController::class, 'store'])->name('skincare-items.store');
    Route::get('skincare-items/{skincareItem}/edit', [SkincareItemController::class, 'edit'])
        ->whereNumber('skincareItem')
        ->name('skincare-items.edit');
    Route::put('skincare-items/{skincareItem}', [SkincareItemController::class, 'update'])
        ->whereNumber('skincareItem')
        ->name('skincare-items.update');
    Route::post('skincare-items/{skincareItem}/archive', [SkincareItemController::class, 'archive'])
        ->whereNumber('skincareItem')
        ->name('skincare-items.archive');
    Route::post('skincare-items/{skincareItem}/unarchive', [SkincareItemController::class, 'unarchive'])
        ->whereNumber('skincareItem')
        ->name('skincare-items.unarchive');
    Route::delete('skincare-items/{skincareItem}', [SkincareItemController::class, 'destroy'])
        ->whereNumber('skincareItem')
        ->name('skincare-items.destroy');
});

require __DIR__.'/auth.php';
