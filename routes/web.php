<?php

use App\Http\Controllers\AssistanceLogController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Landing page redirects to login
Route::get('/', fn() => redirect()->route('login'));

// Dashboard (requires auth) - now with statistics
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
});

// Authenticated routes (requires active account)
Route::middleware(['auth', 'user.active'])->group(function () {
    // Profile management
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Beneficiary Management
    Route::resource('beneficiaries', BeneficiaryController::class);
    
    Route::post('/beneficiaries/check-duplicates', [BeneficiaryController::class, 'checkDuplicates'])
        ->name('beneficiaries.check-duplicates');
    
    Route::get('/beneficiaries/{beneficiary}/certificate', [BeneficiaryController::class, 'certificate'])
        ->name('beneficiaries.certificate');

    // Assistance Logs
    Route::get('/beneficiaries/{beneficiary}/assistance/create', [AssistanceLogController::class, 'create'])
        ->name('assistance.create');
    Route::post('/beneficiaries/{beneficiary}/assistance', [AssistanceLogController::class, 'store'])
        ->name('assistance.store');
    Route::get('/beneficiaries/{beneficiary}/assistance/{assistanceLog}', [AssistanceLogController::class, 'show'])
        ->name('assistance.show');

    // Import/Export
    Route::get('/import', [\App\Http\Controllers\ImportExportController::class, 'showImport'])->name('import.index');
    Route::post('/import', [\App\Http\Controllers\ImportExportController::class, 'import'])->name('import.process');
    Route::post('/import/preview', [\App\Http\Controllers\ImportExportController::class, 'previewImport'])->name('import.preview');
    Route::post('/import/resolve', [\App\Http\Controllers\ImportExportController::class, 'resolveImport'])->name('import.resolve');
    Route::get('/import/template', [\App\Http\Controllers\ImportExportController::class, 'downloadTemplate'])->name('import.template');
    Route::get('/import/errors', [\App\Http\Controllers\ImportExportController::class, 'downloadErrors'])->name('import.errors');
    
    // Export with filters
    Route::post('/export/preview', [\App\Http\Controllers\ImportExportController::class, 'previewExport'])->name('export.preview');
    Route::get('/export/beneficiaries', [\App\Http\Controllers\ImportExportController::class, 'export'])->name('export.beneficiaries');
    Route::get('/export/beneficiaries/single', [\App\Http\Controllers\ImportExportController::class, 'exportSingle'])->name('export.beneficiaries.single');

    // Activity Logs
    Route::get('/activity-logs', function () {
        return Inertia::render('ActivityLogs/Index', [
            'activities' => \Spatie\Activitylog\Models\Activity::with('causer')
                ->latest()
                ->paginate(50),
        ]);
    })->name('activity-logs.index');
});

// User Management (Admin only) - separate route group
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/users', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle-active', [\App\Http\Controllers\UserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::post('/users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('/users/{user}/restore', [\App\Http\Controllers\UserController::class, 'restore'])->name('users.restore');
});

require __DIR__.'/auth.php';
