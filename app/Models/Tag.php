<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    public $timestamps = false;

    protected $fillable = ['name'];

    public function issues(): MorphToMany
    {
        return $this->morphedByMany(Issue::class, 'taggable');
    }

    public function initiatives(): MorphToMany
    {
        return $this->morphedByMany(Initiative::class, 'taggable');
    }
}
