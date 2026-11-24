<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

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
        View::composer('layouts.dashboard', function (ViewContract $view): void {
            $data = $view->getData();
            $isAdmin = array_key_exists('isAdmin', $data)
                ? (bool) $data['isAdmin']
                : (bool) auth()->user()?->isAdmin();

            $view->with('isAdmin', $isAdmin);
        });
    }
}
