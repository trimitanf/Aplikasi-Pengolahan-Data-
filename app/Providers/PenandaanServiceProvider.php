<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class PenandaanServiceProvider extends ServiceProvider
{
    /**
     * Register Penandaan module services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap Penandaan module views, Blade components, and routes.
     */
    public function boot(): void
    {
        // Daftarkan namespace view eksplisit 'penandaan::' agar terisolasi dari modul Iklan
        // dan kompatibel lintas sistem operasi (case-sensitive Linux & Windows).
        $this->loadViewsFrom(resource_path('views/Penandaan'), 'penandaan');

        $componentsPath = resource_path('views/Penandaan/components');
        if (is_dir($componentsPath)) {
            Blade::anonymousComponentPath($componentsPath, 'penandaan');
        }

        // Muat rute khusus modul Pengawasan Penandaan
        $this->loadRoutesFrom(base_path('routes/penandaan.php'));
    }
}
