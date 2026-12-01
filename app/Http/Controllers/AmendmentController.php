<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAmendmentRequest;
use App\Models\Amendment;
use App\Models\Initiative;
use App\Models\Notification;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AmendmentController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private AuditLogger $auditLogger,
    ) {}

    public function store(StoreAmendmentRequest $request, Initiative $initiative): RedirectResponse
    {
        $this->authorizeMembership($initiative);

        $amendment = Amendment::create([
            'initiative_id' => $initiative->id,
            'author_id' => $request->user()->id,
            'body' => $request->string('body'),
        ]);

        if ($initiative->author_id !== $request->user()->id) {
            $this->notifications->notifyMember($initiative->author, Notification::TYPE_AMENDMENT_PROPOSED, $amendment);
        }

        return redirect()->route('issues.show', $initiative->issue)->with('status', 'amendment-created');
    }

    /**
     * Solo l'autore della initiative decide se accettare l'emendamento —
     * mai un pannello, mai un'AI.
     */
    public function decide(Request $request, Amendment $amendment): RedirectResponse
    {
        abort_unless($amendment->initiative->author_id === auth()->id(), 403);
        abort_if($amendment->isDecided(), 422, 'Questo emendamento è già stato deciso.');

        $data = $request->validate([
            'accepted' => ['required', 'boolean'],
        ]);

        $amendment->update([
            'accepted' => $data['accepted'],
            'decided_at' => now(),
        ]);

        $this->auditLogger->log('amendment_decided', $amendment, auth()->user(), ['accepted' => $data['accepted']]);

        return redirect()->route('issues.show', $amendment->initiative->issue)->with('status', 'amendment-decided');
    }

    public function support(Request $request, Amendment $amendment): RedirectResponse
    {
        $this->authorizeMembership($amendment->initiative);
        abort_if($amendment->isDecided(), 422, 'Questo emendamento è già stato deciso.');

        $data = $request->validate([
            'level' => ['required', 'integer', 'between:1,5'],
        ]);

        $amendment->supporters()->syncWithoutDetaching([
            auth()->id() => ['level' => $data['level']],
        ]);

        return redirect()->route('issues.show', $amendment->initiative->issue)->with('status', 'support-recorded');
    }

    private function authorizeMembership(Initiative $initiative): void
    {
        if (! $initiative->issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }
    }
}
