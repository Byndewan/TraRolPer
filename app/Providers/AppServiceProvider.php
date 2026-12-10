<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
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
        Paginator::useBootstrapFive();

        if ($proxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Pengaturan situs dipakai hampir di semua halaman: ambil sekali per request.
        View::composer(['front.*', 'user.*', 'email.*', 'pdf.*'], function ($view) {
            static $setting = null;
            $setting ??= Setting::first() ?? new Setting();
            if (!array_key_exists('setting', $view->getData())) {
                $view->with('setting', $setting);
            }
        });
    }
}
