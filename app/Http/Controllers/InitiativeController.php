<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInitiativeRequest;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;

class InitiativeController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function store(StoreInitiativeRequest $request, Issue $issue): RedirectResponse
    {
        $this->authorizeMembership($issue);

        $initiative = Initiative::create([
            'issue_id' => $issue->id,
            'author_id' => $request->user()->id,
            'title' => $request->string('title'),
            'body' => $request->string('body'),
        ]);

        $this->notifications->notifyArea($issue->area, Notification::TYPE_NEW_INITIATIVE, $initiative, $request->user());

        return redirect()->route('issues.show', $issue)->with('status', 'initiative-created');
    }

    public function support(Issue $issue, Initiative $initiative): RedirectResponse
    {
        $this->authorizeMembership($issue);
        abort_unless($initiative->issue_id === $issue->id, 404);

        $initiative->supporters()->syncWithoutDetaching([
            auth()->id() => ['created_at' => now()],
        ]);

        return redirect()->route('issues.show', $issue)->with('status', 'support-added');
    }

    public function unsupport(Issue $issue, Initiative $initiative): RedirectResponse
    {
        $this->authorizeMembership($issue);
        abort_unless($initiative->issue_id === $issue->id, 404);

        $initiative->supporters()->detach(auth()->id());

        return redirect()->route('issues.show', $issue)->with('status', 'support-removed');
    }

    private function authorizeMembership(Issue $issue): void
    {
        if (! $issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }
    }
}
