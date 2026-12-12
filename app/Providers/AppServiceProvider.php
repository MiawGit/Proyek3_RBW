<?php

namespace App\Providers;

use App\Models\Jenis;
use App\Models\Seri;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.custom');

        View::composer('layouts.app', function ($view) {
            $view->with([
                'navSeri' => Seri::orderBy('id')->get(),
                'navJenis' => Jenis::orderBy('id')->get(),
            ]);
        });
    }
}
