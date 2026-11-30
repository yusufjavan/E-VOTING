<?php

namespace App\Providers;

use App\Repositories\Eloquent\EloquentHasilSuaraRepository;
use App\Repositories\Eloquent\EloquentKandidatRepository;
use App\Repositories\Eloquent\EloquentPemilihRepository;
use App\Repositories\Eloquent\EloquentPengaturanRepository;
use App\Repositories\Eloquent\EloquentPengumumanRepository;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(KandidatRepository::class, EloquentKandidatRepository::class);
        $this->app->bind(PemilihRepository::class, EloquentPemilihRepository::class);
        $this->app->bind(PengaturanRepository::class, EloquentPengaturanRepository::class);
        $this->app->bind(PengumumanRepository::class, EloquentPengumumanRepository::class);
        $this->app->bind(HasilSuaraRepository::class, EloquentHasilSuaraRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // PRD §8: HTTPS wajib di seluruh halaman saat produksi. Dapat dimatikan
        // sementara (FORCE_HTTPS=false) untuk deploy awal tanpa TLS; WAJIB
        // dihidupkan lagi sebelum pemungutan suara nyata.
        if ($this->app->environment('production') && filter_var(env('FORCE_HTTPS', true), FILTER_VALIDATE_BOOL)) {
            URL::forceScheme('https');
        }

        View::composer(['components.footer', 'components.navbar'], function ($view): void {
            $view->with('siteSettings', app(PengaturanRepository::class)->semua());
        });
    }
}
