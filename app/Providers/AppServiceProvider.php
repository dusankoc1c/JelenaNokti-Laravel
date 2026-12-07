<?php

namespace App\Providers;

use App\Services\AdminDashboardService;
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
        // Broj zahteva koji cekaju potvrdu, za oznaku u admin meniju (na svakoj admin stranici)
        View::composer('layouts.admin-panel', function ($view) {
            $view->with('pendingCount', app(AdminDashboardService::class)->pendingCount());
        });
    }
}
