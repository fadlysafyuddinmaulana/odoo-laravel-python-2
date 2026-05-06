<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/products', [ProductController::class, 'index']);
Route::get('/sync-products', [ProductController::class, 'sync']);
Route::get('/analyze-products', [ProductController::class, 'analyze']);
Route::get('/analyze-products-view', [ProductController::class, 'analyzeView']);