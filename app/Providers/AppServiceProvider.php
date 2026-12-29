<?php

namespace App\Providers;

use App\Http\Responses\AdminLoginResponse;
use App\Support\RuntimeConfig;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            LoginResponse::class,
            AdminLoginResponse::class,
        );
    }

    public function boot(): void
    {
        RuntimeConfig::applyMail();
    }
}
