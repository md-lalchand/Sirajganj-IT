<?php

namespace App\Providers;

use App\Contracts\DnsTxtResolver;
use App\Support\Commercial\NativeDnsTxtResolver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DnsTxtResolver::class, NativeDnsTxtResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
