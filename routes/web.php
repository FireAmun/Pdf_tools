<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PDFController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Public route - PDF Toolkit homepage
Route::get('/', [PDFController::class, 'dashboard'])->name('pdf.dashboard');

// PDF Operations (can be used by guests or authenticated users)
Route::prefix('pdf')->name('pdf.')->group(function () {
    Route::post('/merge', [PDFController::class, 'merge'])->name('merge');
    Route::post('/split', [PDFController::class, 'split'])->name('split');
    Route::post('/compress', [PDFController::class, 'compress'])->name('compress');
    Route::post('/from-images', [PDFController::class, 'fromImages'])->name('from-images');
    Route::post('/secure', [PDFController::class, 'secure'])->name('secure');
    Route::get('/download/{filename}', [PDFController::class, 'download'])->name('download');
    Route::get('/system-check', [PDFController::class, 'systemCheck'])->name('system-check');
});

// Test route to check file storage
Route::get('/test-storage', function() {
    $testFile = storage_path('app/pdfs/test.txt');
    file_put_contents($testFile, 'Test file content');

    return [
        'storage_path' => storage_path('app/pdfs/'),
        'test_file_exists' => file_exists($testFile),
        'files_in_directory' => array_diff(scandir(storage_path('app/pdfs/')), ['.', '..']),
        'directory_writable' => is_writable(storage_path('app/pdfs/'))
    ];
});

// Test download route
Route::get('/test-download', function() {
    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n196\n%%EOF";

    return response($pdfContent, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="test.pdf"',
        'Content-Length' => strlen($pdfContent),
    ]);
});

// Simple direct PDF download test
Route::get('/simple-pdf', function() {
    return response()->streamDownload(function() {
        echo "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n196\n%%EOF";
    }, 'simple-test.pdf', [
        'Content-Type' => 'application/pdf'
    ]);
});

// Authentication routes (optional - users can use tools without login)
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
