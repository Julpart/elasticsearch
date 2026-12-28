<?php

namespace App\Services\Search\DTO;

readonly class QuestionSearchFilter
{
    public const COMPLEXITIES = [
        'Простой',
        'Средний',
        'Сложный',
        'Оценить',
    ];

    public function __construct(
        public ?string $query = null,
        public bool $searchInAnswers = false,
        public ?string $tag = null,
        public ?string $complexity = null,
        public ?string $author = null,
        public ?string $answerAuthor = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?bool $hasAccepted = null,
        public int $page = 1,
        public int $perPage = 15,
    ) {}

    public function hasActiveFilters(): bool
    {
        return $this->query !== null
            || $this->tag !== null
            || $this->complexity !== null
            || $this->author !== null
            || $this->answerAuthor !== null
            || $this->dateFrom !== null
            || $this->dateTo !== null
            || $this->hasAccepted !== null;
    }
}
