<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\FileScannerInterface;
use App\Services\BasicFileScanner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\JobPosting;
use App\Observers\JobPostingObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */

public function register(): void
{
    $this->app->bind(
        FileScannerInterface::class,
        BasicFileScanner::class
    );
}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)->by(
        strtolower($request->input('email', ''))
        .'|'.$request->ip()
    );
});

RateLimiter::for('register', function (Request $request) {
    return Limit::perMinute(3)->by($request->ip());
});


JobPosting::observe(JobPostingObserver::class);
    }
}
