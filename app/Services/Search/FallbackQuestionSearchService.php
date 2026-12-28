<?php

namespace App\Services\Search;

use App\Services\Search\Contracts\QuestionSearchServiceInterface;
use App\Services\Search\DTO\QuestionSearchFilter;
use App\Services\Search\DTO\QuestionSearchResult;
use Psr\Log\LoggerInterface;
use Throwable;

class FallbackQuestionSearchService implements QuestionSearchServiceInterface
{
    public function __construct(
        private readonly ElasticsearchQuestionSearchService $elasticsearch,
        private readonly SqlQuestionSearchService $sql,
        private readonly LoggerInterface $logger,
        private readonly bool $enabled = true,
        private readonly bool $fallbackEnabled = true,
    ) {}

    public function search(QuestionSearchFilter $filter): QuestionSearchResult
    {
        if (! $this->enabled) {
            return $this->sql->search($filter);
        }

        try {
            return $this->elasticsearch->search($filter);
        } catch (Throwable $exception) {
            $this->logger->error('Elasticsearch search failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'query' => $filter->query,
                'page' => $filter->page,
                'fallback_enabled' => $this->fallbackEnabled,
            ]);

            if (! $this->fallbackEnabled) {
                throw $exception;
            }

            return $this->searchWithFallback($filter);
        }
    }

    private function searchWithFallback(QuestionSearchFilter $filter): QuestionSearchResult
    {
        $result = $this->sql->search($filter);

        return new QuestionSearchResult(
            questions: $result->questions,
            total: $result->total,
            tookMs: $result->tookMs,
            engine: 'MySQL (fallback)',
            aggregations: $result->aggregations,
        );
    }
}
