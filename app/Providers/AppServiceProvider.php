<?php

namespace App\Providers;

use App\Models\DentalLabPayment;
use App\Observers\DentalLabPaymentObserver;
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
        // Mirror clinic→lab payments into the expenses ledger for clinics that
        // opted into auto-capture (the observer no-ops otherwise).
        DentalLabPayment::observe(DentalLabPaymentObserver::class);
    }
}
