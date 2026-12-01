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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daftarkan namespace view eksplisit untuk modul Penandaan agar tidak bentrok dengan modul Iklan
        // dan kompatibel lintas sistem operasi (case-sensitive Linux & Windows).
        $this->loadViewsFrom(resource_path('views/Penandaan'), 'penandaan');
    }
}
