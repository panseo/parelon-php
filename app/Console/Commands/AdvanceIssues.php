<?php

namespace App\Console\Commands;

use App\Models\Amendment;
use App\Models\Area;
use App\Models\Issue;
use App\Models\Notification;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sostituisce il demone `lf_update` del vecchio core LiquidFeedback: avanza
 * le fasi delle issue scadute e fa scorrere la coda FIFO per area.
 *
 * Pensato per girare ogni ora via schedule (routes/console.php).
 */
class AdvanceIssues extends Command
{
    protected $signature = 'parelon:advance-issues';

    protected $description = 'Avanza le fasi delle issue scadute e fa scorrere la coda FIFO per area';

    private NotificationService $notifications;

    private AuditLogger $auditLogger;

    public function handle(NotificationService $notifications, AuditLogger $auditLogger): int
    {
        $this->notifications = $notifications;
        $this->auditLogger = $auditLogger;

        $this->advanceExpiredPhases();
        $this->promoteQueuedIssues();

        return self::SUCCESS;
    }

    private function advanceExpiredPhases(): void
    {
        Issue::where('state', Issue::STATE_ACTIVE)
            ->whereNotNull('phase_deadline_at')
            ->where('phase_deadline_at', '<=', now())
            ->each(function (Issue $issue) {
                match ($issue->phase) {
                    Issue::PHASE_ADMISSION => $this->resolveAdmission($issue),
                    Issue::PHASE_DISCUSSION => $this->startVoting($issue),
                    Issue::PHASE_VOTING => $this->tallyFirstRound($issue),
                    Issue::PHASE_BALLOTTAGGIO => $this->tallyBallottaggio($issue),
                    default => null,
                };
            });
    }

    private function resolveAdmission(Issue $issue): void
    {
        $quorumReached = $issue->initiatives()
            ->withCount('supporters')
            ->get()
            ->contains(fn ($initiative) => $initiative->supporters_count >= $issue->quorum_required);

        if (! $quorumReached) {
            $issue->update([
                'phase' => Issue::PHASE_REJECTED,
                'state' => Issue::STATE_CLOSED,
            ]);

            $this->notifyPhaseChange($issue);
            $this->info("Issue #{$issue->id}: quorum di ammissione non raggiunto, rifiutata.");

            return;
        }

        $issue->update([
            'phase' => Issue::PHASE_DISCUSSION,
            'phase_started_at' => now(),
            'phase_deadline_at' => now()->addDays(config('parelon.phase_days.discussion')),
        ]);

        $this->notifyPhaseChange($issue);
        $this->info("Issue #{$issue->id}: ammessa, passa in discussione.");
    }

    private function startVoting(Issue $issue): void
    {
        $rejected = Amendment::whereIn('initiative_id', $issue->initiatives()->pluck('id'))
            ->whereNull('accepted')
            ->update(['accepted' => false, 'decided_at' => now()]);

        if ($rejected > 0) {
            $this->info("Issue #{$issue->id}: {$rejected} emendamento/i non deciso/i, rifiutato/i automaticamente.");
        }

        $issue->update([
            'phase' => Issue::PHASE_VOTING,
            'phase_started_at' => now(),
            'phase_deadline_at' => now()->addDays(config('parelon.phase_days.voting')),
        ]);

        $this->notifyPhaseChange($issue);
        $this->info("Issue #{$issue->id}: passa al voto.");
    }

    private function tallyFirstRound(Issue $issue): void
    {
        $tally = $this->tally($issue, round: 1);

        if ($tally->isEmpty()) {
            $this->finish($issue, winningInitiativeId: null);

            return;
        }

        $total = $tally->sum('votes_count');
        $top = $tally->first();

        if ($top->votes_count / $total > 0.5) {
            $this->finish($issue, winningInitiativeId: $top->initiative_id);

            return;
        }

        $issue->update([
            'phase' => Issue::PHASE_BALLOTTAGGIO,
            'voting_round' => 2,
            'phase_started_at' => now(),
            'phase_deadline_at' => now()->addDays(config('parelon.phase_days.ballottaggio')),
        ]);

        $this->notifyPhaseChange($issue);
        $this->info("Issue #{$issue->id}: nessuna maggioranza assoluta, si va al ballottaggio.");
    }

    private function tallyBallottaggio(Issue $issue): void
    {
        $tally = $this->tally($issue, round: 2);

        if ($tally->isEmpty()) {
            $this->finish($issue, winningInitiativeId: null);

            return;
        }

        if ($tally->count() > 1 && $tally[0]->votes_count === $tally[1]->votes_count) {
            // Parità: nessun vincitore, per non deciderla con una regola
            // arbitraria non concordata.
            $this->finish($issue, winningInitiativeId: null);

            return;
        }

        $this->finish($issue, winningInitiativeId: $tally->first()->initiative_id);
    }

    private function tally(Issue $issue, int $round)
    {
        return $issue->votes()
            ->where('round', $round)
            ->whereNotNull('initiative_id')
            ->select('initiative_id', DB::raw('count(*) as votes_count'))
            ->groupBy('initiative_id')
            ->orderByDesc('votes_count')
            ->get();
    }

    private function finish(Issue $issue, ?int $winningInitiativeId): void
    {
        $issue->update([
            'phase' => Issue::PHASE_FINISHED,
            'state' => Issue::STATE_CLOSED,
            'winning_initiative_id' => $winningInitiativeId,
        ]);

        $this->notifyPhaseChange($issue);
        $this->info($winningInitiativeId
            ? "Issue #{$issue->id}: conclusa, vince l'initiative #{$winningInitiativeId}."
            : "Issue #{$issue->id}: conclusa senza un vincitore.");
    }

    private function notifyPhaseChange(Issue $issue): void
    {
        $this->notifications->notifyArea($issue->area, Notification::TYPE_PHASE_CHANGED, $issue);
        $this->auditLogger->log('phase_advanced', $issue, payload: ['phase' => $issue->phase, 'state' => $issue->state]);
    }

    private function promoteQueuedIssues(): void
    {
        $maxConcurrent = config('parelon.max_concurrent_issues_per_area');

        Area::all()->each(function (Area $area) use ($maxConcurrent) {
            $activeCount = Issue::where('area_id', $area->id)
                ->where('state', Issue::STATE_ACTIVE)
                ->count();

            $slots = $maxConcurrent - $activeCount;

            if ($slots <= 0) {
                return;
            }

            Issue::where('area_id', $area->id)
                ->where('state', Issue::STATE_QUEUED)
                ->orderBy('queue_entered_at')
                ->limit($slots)
                ->get()
                ->each(function (Issue $issue) use ($area) {
                    $population = $area->members()->count();

                    $issue->update([
                        'state' => Issue::STATE_ACTIVE,
                        'phase_started_at' => now(),
                        'phase_deadline_at' => now()->addDays(config('parelon.phase_days.admission')),
                        'population_snapshot' => $population,
                        'quorum_required' => (int) ceil($population * ((float) $area->quorum_percent) / 100),
                    ]);

                    $this->info("Issue #{$issue->id}: esce dalla coda FIFO, entra in admission.");
                });
        });
    }
}
