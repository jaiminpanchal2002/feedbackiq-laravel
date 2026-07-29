<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ThemeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/companies', [CompanyController::class, 'index']);

        Route::prefix('companies/{company}')->middleware('company.member')->group(function () {
            Route::post('/members', [CompanyController::class, 'addMember']);
            Route::apiResource('projects', ProjectController::class);
            Route::apiResource('themes', ThemeController::class)->only(['index', 'show']);

            Route::prefix('projects/{project}')->group(function () {
                Route::get('/feedback', [FeedbackController::class, 'index']);
                Route::post('/feedback', [FeedbackController::class, 'store'])
                    ->middleware('throttle:feedback-ingest');
                Route::get('/feedback/{feedback}', [FeedbackController::class, 'show']);
            });

            Route::prefix('analytics')->group(function () {
                Route::get('/trends', [AnalyticsController::class, 'trends']);
                Route::get('/themes', [AnalyticsController::class, 'themes']);
                Route::get('/urgent', [AnalyticsController::class, 'urgent']);
            });
        });
    });
});
