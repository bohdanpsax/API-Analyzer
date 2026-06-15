<?php

use App\Http\Controllers\AnalyzerController;
use App\Http\Controllers\RewriterController;
use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnalyzerController::class, 'index'])->name('analyzer');
Route::post('/analyze', [AnalyzerController::class, 'analyze'])->name('analyzer.analyze');
Route::get('/report/{report}', [AnalyzerController::class, 'show'])->name('report.show');
Route::post('/rewrite/{report}', [RewriterController::class, 'rewrite'])->name('rewriter.rewrite');
Route::get('/rewriter/{report}', [RewriterController::class, 'show'])->name('rewriter.show');
Route::get('/export/{report}', [ExportController::class, 'export'])->name('export');
Route::get('/rewrite/{report}/progress', [RewriterController::class, 'progress'])->name('rewriter.progress');