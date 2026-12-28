<?php

namespace App\Jobs;

use App\Models\Question;
use App\Services\Elasticsearch\QuestionIndexSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexQuestionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $questionId,
    ) {}

    public function handle(QuestionIndexSync $indexSync): void
    {
        $question = Question::query()
            ->with(['tags:id,name', 'answers'])
            ->find($this->questionId);

        if ($question === null) {
            $indexSync->delete($this->questionId);

            return;
        }

        $indexSync->index($question);
    }
}
