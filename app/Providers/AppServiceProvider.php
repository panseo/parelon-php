<?php

namespace App\Providers;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Alias brevi e stabili per i riferimenti polimorfici
        // (random_panels.subject_type), invece del nome di classe completo.
        Relation::enforceMorphMap([
            'issue' => Issue::class,
        ]);
    }
}
