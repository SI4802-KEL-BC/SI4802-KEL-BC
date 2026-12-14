<?php

namespace App\Providers;

use App\Models\AktivitasPemilahan;
use App\Observers\AktivitasPemilahanObserver;
use App\Policies\AktivitasPolicy;
use App\Services\HttpVerifikasiOtomatisService;
use App\Services\MockVerifikasiOtomatisService;
use App\Services\VerifikasiOtomatisService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Model klasifikasi gambar: ml-service (YOLO) bila PILAHKU_AI_DRIVER=http, selain itu hasil tiruan (mock).
        $this->app->bind(VerifikasiOtomatisService::class, fn () => config('pilahku.ai.driver') === 'http'
            ? $this->app->make(HttpVerifikasiOtomatisService::class)
            : $this->app->make(MockVerifikasiOtomatisService::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama policy mengikuti spec (AktivitasPolicy), bukan konvensi AktivitasPemilahanPolicy.
        Gate::policy(AktivitasPemilahan::class, AktivitasPolicy::class);

        // PBI-15: notifikasi hasil verifikasi dipicu di satu tempat.
        AktivitasPemilahan::observe(AktivitasPemilahanObserver::class);
    }
}
