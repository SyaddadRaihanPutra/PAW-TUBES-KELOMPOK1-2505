<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Support\Access;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        // PDF lebih kecil: hanya huruf yang dipakai yang disematkan.
        config(['dompdf.options.enable_font_subsetting' => true]);
        Carbon::setLocale('id');

        View::composer('*', function ($view) {
            $view->with('storeName', once(fn () => Schema::hasTable('settings') ? Setting::current()->store_name : 'Batik Bimi'));
        });

        foreach (Access::MAP as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->is_active && $user->hasRole(...$roles));
        }
    }
}
