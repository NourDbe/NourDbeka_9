<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\JobPostingController;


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

});
