<?php

namespace App\Providers;

use App\Models\Dataset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class IklanServiceProvider extends ServiceProvider
{
    /**
     * Register Iklan module services.
     */
    public function register(): void
    {
        //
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
