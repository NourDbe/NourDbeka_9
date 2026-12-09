<?php

namespace App\Providers;

use App\Contracts\FileScannerInterface;
use App\Models\JobPosting;
use App\Observers\JobPostingObserver;
use App\Services\ClamAvFileScanner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            FileScannerInterface::class,
            ClamAvFileScanner::class
        );
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(
                strtolower($request->input('email', ''))
                . '|' . $request->ip()
            );
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        JobPosting::observe(JobPostingObserver::class);
    }
}
