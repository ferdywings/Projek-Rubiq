<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/category', function () {
    return view('category');
});

Route::get('/penilaian', function () {
    return view('penilaian');
});

Route::get('/rekomendasi', function () {
    return view('rekomendasi');
});

Route::get('/review', function () {
    return view('review');
});

Route::get('/form', function () {
    return view('form');
});

Route::get('/dataset/{filename}', function ($filename) {
    $path = storage_path("app/dataset/$filename");
    if (!file_exists($path)) {
        abort(404, "File CSV tidak ditemukan");
    }
    return response()->file($path, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'inline; filename="' . $filename . '"'
    ]);
});

// API Routes
Route::get('/api/recommendations/{category}', [App\Http\Controllers\RecommendationController::class, 'getRecommendations']);
Route::get('/api/reviews', [App\Http\Controllers\PenilaianController::class, 'getReviews']);

