<?php

namespace App\Models;

use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'name',
        'description',
        'quorum_percent',
        'committee_quorum_percent',
        'panel_size',
    ];

    protected function casts(): array
    {
        return [
            'quorum_percent' => 'decimal:1',
            'committee_quorum_percent' => 'decimal:1',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'area_member')
            ->withPivot('joined_at');
    }
}
