<?php

namespace App\Http\Controllers;

use App\Models\CommitteeRequest;
use App\Models\Issue;
use App\Models\RandomPanel;
use Illuminate\Http\RedirectResponse;

class CommitteeRequestController extends Controller
{
    public function store(Issue $issue): RedirectResponse
    {
        if (! $issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }

        CommitteeRequest::firstOrCreate([
            'issue_id' => $issue->id,
            'requested_by' => auth()->id(),
        ], [
            'created_at' => now(),
        ]);

        $this->convenePanelIfQuorumReached($issue);

        return redirect()->route('issues.show', $issue)->with('status', 'committee-requested');
    }

    private function convenePanelIfQuorumReached(Issue $issue): void
    {
        $alreadyConvened = $issue->committeePanels()
            ->where('purpose', RandomPanel::PURPOSE_COMMITTEE_OPINION)
            ->exists();

        if ($alreadyConvened) {
            return;
        }

        $area = $issue->area;
        $population = $area->members()->count();
        $threshold = max(1, (int) ceil($population * ((float) $area->committee_quorum_percent) / 100));

        if ($issue->committeeRequests()->count() < $threshold) {
            return;
        }

        $panel = $issue->committeePanels()->create([
            'purpose' => RandomPanel::PURPOSE_COMMITTEE_OPINION,
            'status' => RandomPanel::STATUS_DELIBERATING,
            'convened_at' => now(),
        ]);

        $panelists = $area->members()
            ->inRandomOrder()
            ->limit($area->panel_size)
            ->get();

        $panel->members()->attach(
            $panelists->pluck('id')->mapWithKeys(fn ($id) => [$id => ['selected_at' => now()]])
        );
    }
}
