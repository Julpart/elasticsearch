<?php

namespace App\Services\Search;

use App\Models\Question;
use App\Services\Elasticsearch\Indices\QuestionIndexDefinition;
use App\Services\Search\Contracts\QuestionSearchServiceInterface;
use App\Services\Search\DTO\QuestionSearchAggregations;
use App\Services\Search\DTO\QuestionSearchFilter;
use App\Services\Search\DTO\QuestionSearchResult;
use Elastic\Elasticsearch\Client;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class ElasticsearchQuestionSearchService implements QuestionSearchServiceInterface
{
    public function __construct(
        private readonly Client $client,
        private readonly QuestionIndexDefinition $indexDefinition,
    ) {}

    public function search(QuestionSearchFilter $filter): QuestionSearchResult
    {
        $startedAt = hrtime(true);

        $response = $this->client->search([
            'index' => $this->indexDefinition->alias(),
            'body' => [
                'query' => $this->buildQuery($filter),
                'aggs' => $this->buildAggregations(),
                'sort' => [
                    ['posted_at' => ['order' => 'desc']],
                    ['id' => ['order' => 'desc']],
                ],
                'from' => ($filter->page - 1) * $filter->perPage,
                'size' => $filter->perPage,
                'track_total_hits' => true,
                '_source' => false,
            ],
        ])->asArray();

        $hits = $response['hits']['hits'] ?? [];
        $total = (int) ($response['hits']['total']['value'] ?? 0);
        $ids = array_map(static fn (array $hit): int => (int) $hit['_id'], $hits);

        $models = empty($ids)
            ? collect()
            : Question::query()
                ->whereIn('id', $ids)
                ->with([
                    'tags:id,name',
                    'comments',
                    'answers',
                    'answers.comments',
                ])
                ->get()
                ->keyBy('id');

        $items = collect($ids)
            ->map(static fn (int $id): ?Question => $models->get($id))
            ->filter()
            ->values();

        $tookMs = round((hrtime(true) - $startedAt) / 1_000_000, 2);

        $paginator = new LengthAwarePaginator(
            items: $items,
            total: $total,
            perPage: $filter->perPage,
            currentPage: $filter->page,
            options: [
                'path' => Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );

        return new QuestionSearchResult(
            questions: $paginator,
            total: $total,
            tookMs: $tookMs,
            engine: 'Elasticsearch',
            aggregations: $this->parseAggregations($response['aggregations'] ?? []),
        );
    }

    private function buildQuery(QuestionSearchFilter $filter): array
    {
        $must = [];
        $filterClauses = [];

        if ($filter->query !== null) {
            $should = [
                [
                    'multi_match' => [
                        'query' => $filter->query,
                        'fields' => ['title^3', 'description'],
                        'fuzziness' => 'AUTO:4,8',
                        'prefix_length' => 2,
                    ],
                ],
            ];

            if ($filter->searchInAnswers) {
                $nestedBool = [
                    'must' => [
                        [
                            'match' => [
                                'answers.body' => [
                                    'query' => $filter->query,
                                    'fuzziness' => 'AUTO:4,8',
                                    'prefix_length' => 2,
                                ],
                            ],
                        ],
                    ],
                ];

                if ($filter->answerAuthor !== null) {
                    $nestedBool['filter'][] = $this->answerAuthorClause($filter->answerAuthor);
                }

                $should[] = [
                    'nested' => [
                        'path' => 'answers',
                        'query' => ['bool' => $nestedBool],
                    ],
                ];
            }

            $must[] = [
                'bool' => [
                    'should' => $should,
                    'minimum_should_match' => 1,
                ],
            ];
        }

        if ($filter->answerAuthor !== null) {
            $filterClauses[] = [
                'nested' => [
                    'path' => 'answers',
                    'query' => [
                        'bool' => [
                            'filter' => [$this->answerAuthorClause($filter->answerAuthor)],
                        ],
                    ],
                ],
            ];
        }

        if ($filter->tag !== null) {
            $filterClauses[] = [
                'term' => [
                    'tags' => [
                        'value' => $filter->tag,
                        'case_insensitive' => true,
                    ],
                ],
            ];
        }

        if ($filter->complexity !== null) {
            $filterClauses[] = [
                'term' => ['complexity' => $filter->complexity],
            ];
        }

        if ($filter->author !== null) {
            $filterClauses[] = [
                'wildcard' => [
                    'author' => [
                        'value' => $this->containsPattern($filter->author),
                        'case_insensitive' => true,
                    ],
                ],
            ];
        }

        if ($filter->dateFrom !== null || $filter->dateTo !== null) {
            $range = [];

            if ($filter->dateFrom !== null) {
                $range['gte'] = $filter->dateFrom.'T00:00:00Z';
            }

            if ($filter->dateTo !== null) {
                $range['lte'] = $filter->dateTo.'T23:59:59.999999Z';
            }

            $filterClauses[] = ['range' => ['posted_at' => $range]];
        }

        if ($filter->hasAccepted !== null) {
            $filterClauses[] = [
                'term' => ['has_accepted_answer' => $filter->hasAccepted],
            ];
        }

        $bool = [];

        if (! empty($must)) {
            $bool['must'] = $must;
        }

        if (! empty($filterClauses)) {
            $bool['filter'] = $filterClauses;
        }

        return empty($bool) ? ['match_all' => (object) []] : ['bool' => $bool];
    }

    private function buildAggregations(): array
    {
        return [
            'top_tags' => [
                'terms' => [
                    'field' => 'tags',
                    'size' => 10,
                ],
            ],
            'by_complexity' => [
                'terms' => [
                    'field' => 'complexity',
                    'size' => 10,
                ],
            ],
            'by_accepted' => [
                'terms' => [
                    'field' => 'has_accepted_answer',
                ],
            ],
        ];
    }

    private function parseAggregations(array $raw): QuestionSearchAggregations
    {
        $tags = array_map(
            static fn (array $bucket): array => [
                'key' => (string) $bucket['key'],
                'count' => (int) $bucket['doc_count'],
            ],
            $raw['top_tags']['buckets'] ?? [],
        );

        $complexities = array_map(
            static fn (array $bucket): array => [
                'key' => (string) $bucket['key'],
                'count' => (int) $bucket['doc_count'],
            ],
            $raw['by_complexity']['buckets'] ?? [],
        );

        $withAccepted = 0;
        $withoutAccepted = 0;

        foreach ($raw['by_accepted']['buckets'] ?? [] as $bucket) {
            $isAccepted = ($bucket['key_as_string'] ?? null) === 'true'
                || $bucket['key'] === true
                || $bucket['key'] === 1;

            if ($isAccepted) {
                $withAccepted = (int) $bucket['doc_count'];
            } else {
                $withoutAccepted = (int) $bucket['doc_count'];
            }
        }

        return new QuestionSearchAggregations(
            tags: $tags,
            complexities: $complexities,
            withAccepted: $withAccepted,
            withoutAccepted: $withoutAccepted,
        );
    }

    private function answerAuthorClause(string $author): array
    {
        return [
            'wildcard' => [
                'answers.author' => [
                    'value' => $this->containsPattern($author),
                    'case_insensitive' => true,
                ],
            ],
        ];
    }

    private function containsPattern(string $value): string
    {
        return '*'.addcslashes($value, '\\*?').'*';
    }
}
