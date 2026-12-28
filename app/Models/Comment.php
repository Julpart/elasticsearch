<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'commentable_type',
    'commentable_id',
    'author',
    'body',
    'posted_at',
])]
class Comment extends Model
{
    protected function casts(): array
    {
        return [
            'commentable_id' => 'integer',
            'posted_at' => 'datetime',
        ];
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
