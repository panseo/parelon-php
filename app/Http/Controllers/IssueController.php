<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIssueRequest;
use App\Models\Area;
use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function create(Area $area): View
    {
        $this->authorizeMembership($area);

        return view('issues.create', ['area' => $area]);
    }

    public function store(StoreIssueRequest $request, Area $area): RedirectResponse
    {
        $this->authorizeMembership($area);

        $maxConcurrent = config('parelon.max_concurrent_issues_per_area');
        $activeCount = Issue::where('area_id', $area->id)
            ->where('state', Issue::STATE_ACTIVE)
            ->count();

        $isActive = $activeCount < $maxConcurrent;

        $issue = Issue::create([
            'area_id' => $area->id,
            'author_id' => $request->user()->id,
            'title' => $request->string('title'),
            'description' => $request->string('description'),
            'state' => $isActive ? Issue::STATE_ACTIVE : Issue::STATE_QUEUED,
            'queue_entered_at' => now(),
            'phase' => Issue::PHASE_ADMISSION,
            'phase_started_at' => $isActive ? now() : null,
            'phase_deadline_at' => $isActive ? now()->addDays(config('parelon.phase_days.admission')) : null,
            'population_snapshot' => $isActive ? $area->members()->count() : null,
            'quorum_required' => $isActive ? $this->quorumFor($area) : null,
        ]);

        return redirect()->route('issues.show', $issue)->with('status', 'issue-created');
    }

    public function show(Issue $issue): View
    {
        return view('issues.show', [
            'issue' => $issue->load([
                'area', 'author', 'initiatives.author', 'initiatives.supporters',
                'initiatives.amendments.supporters', 'committeePanels.opinion', 'tags',
            ]),
        ]);
    }

    private function authorizeMembership(Area $area): void
    {
        if (! $area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }
    }

    private function quorumFor(Area $area): int
    {
        $population = $area->members()->count();

        return (int) ceil($population * ((float) $area->quorum_percent) / 100);
    }
}
