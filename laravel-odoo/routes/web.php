<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AnalysisRunController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/products', [ProductController::class, 'index']);
Route::get('/sync-products', [ProductController::class, 'sync']);
Route::get('/analyze-products', [ProductController::class, 'analyze']);
Route::get('/analyze-products-view', [ProductController::class, 'analyzeView']);

Route::get('/analysis-runs', [AnalysisRunController::class, 'index'])->name('analysis-runs.index');
Route::get('/analysis-runs/{analysisRun}', [AnalysisRunController::class, 'show'])->name('analysis-runs.show');
Route::delete('/analysis-runs', [AnalysisRunController::class, 'destroy'])->name('analysis-runs.destroy');