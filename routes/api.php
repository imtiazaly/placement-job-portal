<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CandidateProfileController;
use App\Http\Controllers\Api\V1\CandidateSearchController;
use App\Http\Controllers\Api\V1\OpportunityController;
use App\Http\Controllers\Api\V1\ResumeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public Auth (throttled: 5 requests per minute)
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('auth.login');

    // Public Opportunities
    Route::get('opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');

    // Protected Routes (Sanctum Bearer Token)
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // Applications list (scoped by role inside controller)
        Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('candidates/{candidateProfile}/resume', [ResumeController::class, 'download'])
            ->name('candidates.resume.download');

        // Candidate-only endpoints
        Route::middleware('role:candidate')->group(function (): void {
            Route::get('candidate/profile', [CandidateProfileController::class, 'show'])->name('candidate.profile.show');
            Route::put('candidate/profile', [CandidateProfileController::class, 'upsert'])->name('candidate.profile.upsert');
            Route::post('opportunities/{opportunity}/apply', [ApplicationController::class, 'apply'])->name('opportunities.apply');
            Route::post('candidate/resume', [ResumeController::class, 'upload'])->name('candidate.resume.upload');
        });

        // Employer & Admin-only endpoints
        Route::middleware('role:employer,admin')->group(function (): void {
            Route::post('opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
            Route::put('opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update');
            Route::delete('opportunities/{opportunity}', [OpportunityController::class, 'destroy'])->name('opportunities.destroy');
            Route::patch('applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status.update');
            Route::get('candidates', [CandidateSearchController::class, 'index'])->name('candidates.index');
        });
    });
});
