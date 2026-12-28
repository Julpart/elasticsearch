<?php

namespace App\Jobs;

use App\Services\Elasticsearch\QuestionIndexSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeleteQuestionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $questionId,
    ) {}

    public function handle(QuestionIndexSync $indexSync): void
    {
        $indexSync->delete($this->questionId);
    }
}
