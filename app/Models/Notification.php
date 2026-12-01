<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends Model
{
    public const TYPE_NEW_INITIATIVE = 'new_initiative';

    public const TYPE_PHASE_CHANGED = 'phase_changed';

    public const TYPE_AMENDMENT_PROPOSED = 'amendment_proposed';

    public const TYPE_COMMITTEE_OPINION_PUBLISHED = 'committee_opinion_published';

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'type',
        'subject_type',
        'subject_id',
        'read_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
