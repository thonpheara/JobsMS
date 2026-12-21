<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Pagination\Paginator;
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
        Paginator::useTailwind();

        // Preserve Windows Winsock & PATH variables when running `php artisan serve`
        if (DIRECTORY_SEPARATOR === '\\' && class_exists(ServeCommand::class)) {
            ServeCommand::$passthroughVariables = array_values(array_unique(array_merge(
                ServeCommand::$passthroughVariables,
                ['SystemRoot', 'Path', 'WINDIR', 'windir', 'TEMP', 'TMP', 'ComSpec']
            )));
        }
    }
}
