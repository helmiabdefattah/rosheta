<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // How sign-in codes reach a phone (config/otp.php). Only "log" exists
        // until an SMS provider is chosen; add its sender here.
        $this->app->bind(\App\Contracts\SmsSender::class, fn () => match (config('otp.driver')) {
            default => new \App\Services\Sms\LogSmsSender,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
