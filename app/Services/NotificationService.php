<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Member;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    /**
     * Notifica tutti i membri dell'area (tranne, opzionalmente, chi ha
     * generato l'evento) con un semplice INSERT in batch — nessuna coda
     * esterna, come deciso.
     */
    public function notifyArea(Area $area, string $type, Model $subject, ?Member $except = null): void
    {
        $memberIds = $area->members()->pluck('members.id')
            ->reject(fn ($id) => $except && $id === $except->id);

        if ($memberIds->isEmpty()) {
            return;
        }

        $now = now();

        Notification::insert($memberIds->map(fn ($memberId) => [
            'member_id' => $memberId,
            'type' => $type,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'created_at' => $now,
        ])->all());
    }

    public function notifyMember(Member $member, string $type, Model $subject): void
    {
        Notification::create([
            'member_id' => $member->id,
            'type' => $type,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'created_at' => now(),
        ]);
    }
}
