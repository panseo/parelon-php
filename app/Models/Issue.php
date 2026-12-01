<?php

namespace App\Models;

use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Issue extends Model
{
    /** @use HasFactory<IssueFactory> */
    use HasFactory;

    public const PHASE_ADMISSION = 'admission';

    public const PHASE_DISCUSSION = 'discussion';

    public const PHASE_VOTING = 'voting';

    public const PHASE_BALLOTTAGGIO = 'ballottaggio';

    public const PHASE_FINISHED = 'finished';

    public const PHASE_REJECTED = 'rejected';

    public const STATE_QUEUED = 'queued';

    public const STATE_ACTIVE = 'active';

    public const STATE_CLOSED = 'closed';

    protected $fillable = [
        'area_id',
        'author_id',
        'title',
        'description',
        'phase',
        'phase_started_at',
        'phase_deadline_at',
        'population_snapshot',
        'quorum_required',
        'voting_round',
        'state',
        'queue_entered_at',
        'winning_initiative_id',
    ];

    protected function casts(): array
    {
        return [
            'phase_started_at' => 'datetime',
            'phase_deadline_at' => 'datetime',
            'queue_entered_at' => 'datetime',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'author_id');
    }

    public function initiatives(): HasMany
    {
        return $this->hasMany(Initiative::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function committeeRequests(): HasMany
    {
        return $this->hasMany(CommitteeRequest::class);
    }

    public function committeePanels(): MorphMany
    {
        return $this->morphMany(RandomPanel::class, 'subject');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function winningInitiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class, 'winning_initiative_id');
    }

    public function isOpenForVoting(): bool
    {
        return in_array($this->phase, [self::PHASE_VOTING, self::PHASE_BALLOTTAGGIO], true);
    }

    /**
     * Le due initiative più votate al primo turno: le uniche su cui si
     * può votare al ballottaggio. Ricalcolate dai voti del turno 1 invece
     * che salvate, per non aggiungere una colonna solo per questo.
     *
     * @return list<int>
     */
    public function ballottaggioCandidateIds(): array
    {
        return $this->votes()
            ->where('round', 1)
            ->whereNotNull('initiative_id')
            ->selectRaw('initiative_id, count(*) as votes_count')
            ->groupBy('initiative_id')
            ->orderByDesc('votes_count')
            ->limit(2)
            ->pluck('initiative_id')
            ->all();
    }
}
