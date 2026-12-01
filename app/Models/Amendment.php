<?php

namespace App\Models;

use Database\Factories\AmendmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Amendment extends Model
{
    /** @use HasFactory<AmendmentFactory> */
    use HasFactory;

    protected $fillable = [
        'initiative_id',
        'author_id',
        'body',
        'accepted',
        'decided_at',
        'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted' => 'boolean',
            'decided_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function initiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'author_id');
    }

    public function supporters(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'amendment_support')
            ->withPivot('level')
            ->withTimestamps();
    }

    public function isDecided(): bool
    {
        return $this->accepted !== null;
    }
}
