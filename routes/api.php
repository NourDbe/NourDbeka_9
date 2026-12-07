<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\JobPostingController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\JobApplicationController;


Route::prefix('v1')->group(function () {

    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'Forsa API is running',
            'version' => '1.0.0',
        ]);
    });
    Route::get('/jobs', [JobPostingController::class, 'index']);

    Route::get('/jobs/search', [JobPostingController::class, 'search']);

    Route::get('/jobs/{jobPosting}', [JobPostingController::class, 'show']);

    // Public authentication routes
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:register');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

// Protected authentication routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/jobs', [JobPostingController::class, 'store']);
    Route::put('/jobs/{jobPosting}', [JobPostingController::class, 'update']);
    Route::delete('/jobs/{jobPosting}', [JobPostingController::class, 'destroy']);
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/applications', [JobApplicationController::class, 'index']);

    Route::post('/jobs/{jobPosting}/applications', [
        JobApplicationController::class,
        'store'
    ]);

    Route::get('/applications/{jobApplication}', [
        JobApplicationController::class,
        'show'
    ]);

    Route::patch('/applications/{jobApplication}/status', [
        JobApplicationController::class,
        'updateStatus'
    ]);

    Route::patch('/applications/{jobApplication}/withdraw', [
        JobApplicationController::class,
        'withdraw'
    ]);
});
});
