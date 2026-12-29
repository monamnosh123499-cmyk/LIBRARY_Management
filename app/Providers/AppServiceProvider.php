<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\View;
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
        View::composer('layout.app', function ($view) {
            $owner = User::where('role', 'library_owner')->first();

            $view->with('unreadCount', $owner?->unreadNotifications()->count() ?? 0);
        });
    }
}
