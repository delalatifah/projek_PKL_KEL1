<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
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
        View::composer('*', function ($view) {
            $settingsPath = storage_path('app/sistem_settings.json');
            $settings = File::exists($settingsPath)
                ? (json_decode(File::get($settingsPath), true) ?? [])
                : [];

            $view->with('sistemSettings', $settings);
        });
    }
}