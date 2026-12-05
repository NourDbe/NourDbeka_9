<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\FileScannerInterface;
use App\Services\BasicFileScanner;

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
        //
    }
}
