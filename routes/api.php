<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\JobPostingController;
use App\Http\Controllers\Api\V1\JobApplicationController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\CompanyVerificationController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Health Check
    |--------------------------------------------------------------------------
    */

    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'Forsa API is running.',
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    /*
    |--------------------------------------------------------------------------
    | Public Job Routes
    |--------------------------------------------------------------------------
    */

    Route::get('/jobs', [JobPostingController::class, 'index']);

    Route::get('/jobs/search', [JobPostingController::class, 'search']);

    Route::get('/jobs/{jobPosting}', [JobPostingController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Protected Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        // Authentication
        Route::post('/logout', [AuthController::class, 'logout']);

        // Company Verification
        Route::patch(
            '/companies/{company}/verification',
            [CompanyVerificationController::class, 'update']
        );

        // Job Management
        Route::post('/jobs', [JobPostingController::class, 'store']);

        Route::put('/jobs/{jobPosting}', [JobPostingController::class, 'update']);

        Route::delete('/jobs/{jobPosting}', [JobPostingController::class, 'destroy']);

        // Job Applications
        Route::get('/applications', [JobApplicationController::class, 'index']);

        Route::post(
            '/jobs/{jobPosting}/applications',
            [JobApplicationController::class, 'store']
        );

        Route::get(
            '/applications/{application}',
            [JobApplicationController::class, 'show']
        );

        Route::patch(
            '/applications/{application}/status',
            [JobApplicationController::class, 'updateStatus']
        );

        Route::patch(
            '/applications/{application}/withdraw',
            [JobApplicationController::class, 'withdraw']
        );

        // Private Attachments
        Route::get(
            '/attachments/{attachment}/download',
            [AttachmentController::class, 'download']
        );
    });
});
