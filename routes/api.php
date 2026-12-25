<?php

use App\Http\Controllers\Api\V1\PortfolioMediaController;
use App\Http\Controllers\Api\V1\PortfolioProjectController;
use App\Http\Controllers\Api\V1\PortfolioSkillController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/portfolio')
    ->name('api.v1.portfolio.')
    ->middleware(['portfolio.token', 'throttle:120,1'])
    ->group(function (): void {
        Route::get('/skills', [PortfolioSkillController::class, 'index'])->name('skills.index');
        Route::post('/skills', [PortfolioSkillController::class, 'store'])->name('skills.store');

        Route::get('/projects', [PortfolioProjectController::class, 'index'])->name('projects.index');
        Route::post('/projects', [PortfolioProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project:slug}', [PortfolioProjectController::class, 'show'])->name('projects.show');
        Route::patch('/projects/{project:slug}', [PortfolioProjectController::class, 'update'])->name('projects.update');

        Route::post('/media', [PortfolioMediaController::class, 'store'])->name('media.store');
        Route::patch('/media/{media}', [PortfolioMediaController::class, 'update'])->name('media.update');
        Route::delete('/media/{media}', [PortfolioMediaController::class, 'destroy'])->name('media.destroy');
    });
