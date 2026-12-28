<?php

namespace App\Services\Elasticsearch;

use App\Models\Question;
use App\Services\Elasticsearch\Indices\QuestionIndexDefinition;
use App\Services\Elasticsearch\Transformers\QuestionDocumentTransformer;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;

class QuestionIndexSync
{
    public function __construct(
        private readonly Client $client,
        private readonly QuestionIndexDefinition $definition,
        private readonly QuestionDocumentTransformer $transformer,
    ) {}

    public function index(Question $question): void
    {
        $question->loadMissing(['tags', 'answers']);

        $this->client->index([
            'index' => $this->definition->alias(),
            'id' => (string) $question->id,
            'refresh' => true,
            'body' => $this->transformer->transform($question),
        ]);
    }

    public function delete(int $questionId): void
    {
        try {
            $this->client->delete([
                'index' => $this->definition->alias(),
                'id' => (string) $questionId,
                'refresh' => true,
            ]);
        } catch (ClientResponseException $exception) {
            if ((int) $exception->getCode() !== 404) {
                throw $exception;
            }
        }
    }
}
