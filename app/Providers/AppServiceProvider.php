<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Links in production always use https when APP_URL does.
        if (Str::startsWith(config('app.url'), 'https://') && $this->app->environment('production')) {
            URL::forceScheme('https');
        }
        Paginator::defaultView('admin.partials.pagination');
        View::composer('admin.layout', function ($view) {
            $view->with('unread', auth()->user()->unreadNotifications()->count());
        });
    }
}
