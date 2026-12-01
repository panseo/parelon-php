<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Database\Eloquent\Model;

/**
 * Coerente con la trasparenza totale dichiarata nel 2013: ogni azione
 * amministrativa o di sistema che cambia lo stato di una Issue,
 * Initiative o Member resta tracciata e consultabile.
 */
class AuditLogger
{
    public function log(string $action, Model $subject, ?Member $actor = null, ?array $payload = null): void
    {
        AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'payload' => $payload,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
