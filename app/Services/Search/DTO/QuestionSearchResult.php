<?php

namespace App\Services\Search\DTO;

use Illuminate\Pagination\LengthAwarePaginator;

readonly class QuestionSearchResult
{
    public function __construct(
        public LengthAwarePaginator $questions,
        public int $total,
        public float $tookMs,
        public string $engine,
        public ?QuestionSearchAggregations $aggregations = null,
    ) {}
}
