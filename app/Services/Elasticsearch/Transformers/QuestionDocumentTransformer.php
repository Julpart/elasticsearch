<?php

namespace App\Services\Elasticsearch\Transformers;

use App\Models\Answer;
use App\Models\Question;

class QuestionDocumentTransformer
{
    public function transform(Question $question): array
    {
        $answers = $question->answers;

        return [
            'id' => (int) $question->id,
            'title' => (string) $question->title,
            'description' => (string) $question->description,
            'author' => (string) $question->author,
            'tags' => $question->tags->pluck('name')->values()->all(),
            'complexity' => (string) $question->complexity,
            'posted_at' => $question->posted_at?->toAtomString(),
            'has_accepted_answer' => $answers->contains('accepted', true),
            'answers' => $answers->map(fn (Answer $answer): array => [
                'author' => (string) $answer->author,
                'body' => (string) $answer->body,
            ])->values()->all(),
        ];
    }
}
