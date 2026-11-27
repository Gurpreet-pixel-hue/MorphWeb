<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\VerificationController;
use App\Http\Middleware\ExtendExecutionTime;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('projects')->name('projects.')->group(function (): void {
    Route::get('/create', [ProjectController::class, 'create'])->name('create');
    Route::post('/', [ProjectController::class, 'store'])->middleware(ExtendExecutionTime::class)->name('store');
    Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');

    // Step 2: Verification Desk (Disambiguation, Blocked Social Fallbacks, Conflicts, Golden Rule Q&A)
    Route::get('/{project}/verify', [VerificationController::class, 'show'])->name('verify');
    Route::post('/{project}/disambiguate', [VerificationController::class, 'disambiguate'])->middleware(ExtendExecutionTime::class)->name('disambiguate');
    Route::post('/{project}/sources/{source}/fallback', [VerificationController::class, 'sourceFallback'])->middleware(ExtendExecutionTime::class)->name('sources.fallback');
    Route::post('/{project}/conflicts/{conflict}/resolve', [VerificationController::class, 'resolveConflict'])->name('conflicts.resolve');
    Route::post('/{project}/questions/{question}/answer', [VerificationController::class, 'answerQuestion'])->name('questions.answer');
    Route::post('/{project}/facts', [VerificationController::class, 'upsertFact'])->name('facts.upsert');
    Route::delete('/{project}/facts/{fact}', [VerificationController::class, 'deleteFact'])->name('facts.delete');
    Route::post('/{project}/generate', [VerificationController::class, 'generate'])->middleware(ExtendExecutionTime::class)->name('generate');

    // Step 3: Studio Editor, Section Regeneration, Rollback, Theme & Publishing
    Route::get('/{project}/studio', [StudioController::class, 'show'])->name('studio');
    Route::post('/{project}/regenerate-all', [StudioController::class, 'regenerateAll'])->middleware(ExtendExecutionTime::class)->name('regenerate_all');
    Route::patch('/{project}/sections/{section}', [StudioController::class, 'updateSection'])->name('sections.update');
    Route::post('/{project}/sections/{section}/regenerate', [StudioController::class, 'regenerateSection'])->middleware(ExtendExecutionTime::class)->name('sections.regenerate');
    Route::post('/{project}/sections/{section}/rollback/{revision}', [StudioController::class, 'rollbackRevision'])->name('sections.rollback');
    Route::post('/{project}/sections/reorder', [StudioController::class, 'reorderSections'])->name('sections.reorder');
    Route::patch('/{project}/settings', [StudioController::class, 'updateSettings'])->name('settings.update');
    Route::post('/{project}/publish', [StudioController::class, 'publish'])->middleware(ExtendExecutionTime::class)->name('publish');
    Route::post('/{project}/unpublish', [StudioController::class, 'unpublish'])->name('unpublish');
});

// Public Published Websites
Route::get('/sites/{slug}', [PublicSiteController::class, 'show'])->name('sites.show');
Route::post('/sites/{slug}/inquiries', [PublicSiteController::class, 'storeInquiry'])->middleware('throttle:10,1')->name('sites.inquiries.store');
