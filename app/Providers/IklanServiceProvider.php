<?php

namespace App\Providers;

use App\Models\Dataset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class IklanServiceProvider extends ServiceProvider
{
    /**
     * Register Iklan module services and backward-compatible class aliases.
     */
    public function register(): void
    {
        $aliases = [
            'App\Services\DashboardService' => \App\Services\Iklan\DashboardService::class,
            'App\Services\DatasetService' => \App\Services\Iklan\DatasetService::class,
            'App\Services\ExportRekapService' => \App\Services\Iklan\ExportRekapService::class,
            'App\Services\ExportStandardisasiService' => \App\Services\Iklan\ExportStandardisasiService::class,
            'App\Services\RekapService' => \App\Services\Iklan\RekapService::class,
            'App\Services\SiptDatasetReader' => \App\Services\Iklan\SiptDatasetReader::class,
            'App\Services\StandardizationService' => \App\Services\Iklan\StandardizationService::class,
        ];

        foreach ($aliases as $alias => $target) {
            if (! class_exists($alias, false)) {
                class_alias($target, $alias);
            }
        }
    }

    /**
     * Bootstrap Iklan module views, Blade components, composers, and routes.
     */
    public function boot(): void
    {
        // Daftarkan namespace view eksplisit 'iklan::' agar terisolasi dari modul Penandaan
        $this->loadViewsFrom(resource_path('views/Iklan'), 'iklan');
        Blade::anonymousComponentPath(resource_path('views/Iklan/components'), 'iklan');

        // Muat rute khusus modul Pengawasan Iklan
        $this->loadRoutesFrom(base_path('routes/iklan.php'));

        // Hitung kotak sampah dataset Iklan hanya saat sidebar Iklan dirender untuk pengguna Iklan
        View::composer('iklan::partials.sidebar', function ($view) {
            $user = auth()->user();
            $trashCount = ($user && $user->canAccessIklan())
                ? ($user->isAdmin()
                    ? Dataset::onlyTrashed()->count()
                    : Dataset::onlyTrashed()->where('uploaded_by', $user->id)->count())
                : 0;

            $view->with('trashCount', $trashCount);
        });
    }
}
