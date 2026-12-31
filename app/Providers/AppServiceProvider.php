<?php

namespace App\Providers;

use App\Services\Pdf\Ghostscript;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Ghostscript::class, fn (): Ghostscript => new Ghostscript(
            binary: config('pdf.ghostscript.binary'),
            timeout: config('pdf.ghostscript.timeout'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
