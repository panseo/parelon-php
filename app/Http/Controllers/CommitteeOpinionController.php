<?php

namespace App\Http\Controllers;

use App\Models\CommitteeOpinion;
use App\Models\Notification;
use App\Models\RandomPanel;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommitteeOpinionController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function store(Request $request, RandomPanel $panel): RedirectResponse
    {
        abort_unless(
            $panel->members()->where('member_id', auth()->id())->exists(),
            403,
            'Solo i membri sorteggiati in questo pannello possono pubblicare il parere.'
        );

        abort_if($panel->status === RandomPanel::STATUS_DECIDED, 422, 'Questo pannello ha già deciso.');

        $data = $request->validate([
            'body' => ['required', 'string'],
        ]);

        $opinion = CommitteeOpinion::create([
            'panel_id' => $panel->id,
            'body' => $data['body'],
            'published_at' => now(),
        ]);

        $panel->update([
            'status' => RandomPanel::STATUS_DECIDED,
            'decided_at' => now(),
        ]);

        $issue = $panel->subject;
        $this->notifications->notifyArea($issue->area, Notification::TYPE_COMMITTEE_OPINION_PUBLISHED, $opinion);

        return redirect()->route('issues.show', $issue)->with('status', 'opinion-published');
    }
}
