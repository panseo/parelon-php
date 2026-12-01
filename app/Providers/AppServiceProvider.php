<?php

namespace App\Providers;

use App\Models\Amendment;
use App\Models\CommitteeOpinion;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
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
            'initiative' => Initiative::class,
            'amendment' => Amendment::class,
            'committee_opinion' => CommitteeOpinion::class,
            'member' => Member::class,
        ]);
    }
}
