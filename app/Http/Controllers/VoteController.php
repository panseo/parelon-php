<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoteRequest;
use App\Models\Issue;
use App\Models\Vote;
use Illuminate\Http\RedirectResponse;

class VoteController extends Controller
{
    public function store(StoreVoteRequest $request, Issue $issue): RedirectResponse
    {
        if (! $issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }

        Vote::updateOrCreate(
            [
                'issue_id' => $issue->id,
                'member_id' => auth()->id(),
                'round' => $issue->voting_round,
            ],
            [
                'initiative_id' => $request->input('initiative_id'),
                'created_at' => now(),
            ]
        );

        return redirect()->route('issues.show', $issue)->with('status', 'vote-cast');
    }
}
