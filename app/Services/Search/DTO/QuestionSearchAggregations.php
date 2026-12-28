<?php

namespace App\Services\Search\DTO;

readonly class QuestionSearchAggregations
{
    public function __construct(
        public array $tags = [],
        public array $complexities = [],
        public int $withAccepted = 0,
        public int $withoutAccepted = 0,
    ) {}

    public function isEmpty(): bool
    {
        return empty($this->tags)
            && empty($this->complexities)
            && $this->withAccepted === 0
            && $this->withoutAccepted === 0;
    }
}
