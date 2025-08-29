<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
USE APP\Repositories\Interfaces\TranslationRepositoryInterface;
USE APP\Repositories\TranslationRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //$this->app->bind(TranslationRepositoryInterface::class, TranslationRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
