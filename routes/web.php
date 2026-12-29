<?php

use App\Http\Controllers\CandidateProfileController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OpportunityApplicationController;
use App\Http\Controllers\OpportunityController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::get('opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::get('opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');

Route::middleware(['auth'])->group(function () {
    Route::middleware('role:candidate')->group(function () {
        Route::get('candidate/profile', [CandidateProfileController::class, 'show'])->name('candidate.profile.show');
        Route::put('candidate/profile', [CandidateProfileController::class, 'upsert'])->name('candidate.profile.upsert');
        Route::post('opportunities/{opportunity}/apply', [OpportunityApplicationController::class, 'store'])->name('opportunities.apply');
    });

    Route::middleware('role:employer,admin')->group(function () {
        Route::apiResource('companies', CompanyController::class);
        Route::post('opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
        Route::put('opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update');
        Route::patch('opportunities/{opportunity}', [OpportunityController::class, 'update']);
        Route::delete('opportunities/{opportunity}', [OpportunityController::class, 'destroy'])->name('opportunities.destroy');
    });
});

require __DIR__ . '/settings.php';
