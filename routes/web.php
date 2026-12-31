<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PdfController::class, 'index'])->name('pdf.index');

Route::prefix('pdf')->name('pdf.')->middleware('throttle:10,1')->group(function (): void {
    Route::post('/merge', [PdfController::class, 'merge'])->name('merge');
    Route::post('/split', [PdfController::class, 'split'])->name('split');
    Route::post('/compress', [PdfController::class, 'compress'])->name('compress');
    Route::post('/convert/pdf-to-images', [PdfController::class, 'pdfToImages'])->name('convert.pdf-to-images');
    Route::post('/convert/images-to-pdf', [PdfController::class, 'imagesToPdf'])->name('convert.images-to-pdf');
    Route::post('/modify', [PdfController::class, 'modify'])->name('modify');
});
