<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pannello di cittadini sorteggiati a rotazione: il corpo decisionale
 * umano condiviso da commissioni tecniche (purpose = committee_opinion,
 * Fase 6) e, se servirà, dalla moderazione AI (purpose = moderation,
 * Fase 11). L'AI segnala, questo pannello decide.
 */
class RandomPanel extends Model
{
    public const PURPOSE_COMMITTEE_OPINION = 'committee_opinion';

    public const PURPOSE_MODERATION = 'moderation';

    public const STATUS_CONVENED = 'convened';

    public const STATUS_DELIBERATING = 'deliberating';

    public const STATUS_DECIDED = 'decided';

    public $timestamps = false;

    protected $fillable = [
        'purpose',
        'subject_type',
        'subject_id',
        'status',
        'convened_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'convened_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'random_panel_members', 'panel_id', 'member_id')
            ->withPivot('selected_at');
    }

    public function opinion(): HasOne
    {
        return $this->hasOne(CommitteeOpinion::class, 'panel_id');
    }
}
