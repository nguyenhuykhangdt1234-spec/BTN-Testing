<?php

namespace App\Providers;

use App\Contracts\CourseResultProvider;
use App\Contracts\InvoiceSynchronizer;
use App\Services\EloquentCourseResultProvider;
use App\Services\InvoiceService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CourseResultProvider::class, EloquentCourseResultProvider::class);
        $this->app->bind(InvoiceSynchronizer::class, InvoiceService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
