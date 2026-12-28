<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'question_id',
    'author',
    'body',
    'posted_at',
    'accepted',
    'upvote_count',
])]
class Answer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'question_id' => 'integer',
            'posted_at' => 'datetime',
            'accepted' => 'boolean',
            'upvote_count' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
