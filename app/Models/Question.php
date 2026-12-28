<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'author',
    'title',
    'description',
    'posted_at',
    'view_count',
    'subscribers_count',
    'complexity',
    'complexity_votes',
])]
class Question extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'view_count' => 'integer',
            'subscribers_count' => 'integer',
            'complexity_votes' => 'integer',
        ];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
