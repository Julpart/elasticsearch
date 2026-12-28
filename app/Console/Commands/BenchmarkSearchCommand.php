<?php

namespace App\Console\Commands;

use App\Services\Search\DTO\QuestionSearchFilter;
use App\Services\Search\ElasticsearchQuestionSearchService;
use App\Services\Search\SqlQuestionSearchService;
use Illuminate\Console\Command;

class BenchmarkSearchCommand extends Command
{
    protected $signature = 'search:benchmark';

    protected $description = '';

    public function handle(
        SqlQuestionSearchService $sqlSearch,
        ElasticsearchQuestionSearchService $esSearch,
    ): int {
        $scenarios = [
            'Full-text: "laravel"' => new QuestionSearchFilter(
                query: 'laravel',
            ),
            'Full-text + filters (php, Средний)' => new QuestionSearchFilter(
                query: 'laravel',
                tag: 'php',
                complexity: 'Средний',
            ),
            'Full-text + answers: "docker"' => new QuestionSearchFilter(
                query: 'docker',
                searchInAnswers: true,
            ),
            'Fuzzy (опечатка): "elastisearch"' => new QuestionSearchFilter(
                query: 'elastisearch',
            ),
            'Filters: javascript, 2020-2022, accepted' => new QuestionSearchFilter(
                tag: 'javascript',
                dateFrom: '2020-01-01',
                dateTo: '2022-12-31',
                hasAccepted: true,
            ),
            'Nested filter: answer_author "alex"' => new QuestionSearchFilter(
                answerAuthor: 'alex',
            ),
        ];

        $this->info('Запуск бенчмарка');

        $rows = [];
        $totalSqlMs = 0.0;
        $totalEsMs = 0.0;

        foreach ($scenarios as $name => $filter) {
            $sqlResult = $sqlSearch->search($filter);
            $esResult = $esSearch->search($filter);

            $totalSqlMs += $sqlResult->tookMs;
            $totalEsMs += $esResult->tookMs;

            $speedup = $esResult->tookMs > 0
                ? round($sqlResult->tookMs / $esResult->tookMs, 1).'x'
                : 'n/a';

            $rows[] = [
                $name,
                number_format($sqlResult->tookMs, 2, '.', ' '),
                number_format($sqlResult->total, 0, '.', ' '),
                number_format($esResult->tookMs, 2, '.', ' '),
                number_format($esResult->total, 0, '.', ' '),
                $speedup,
            ];
        }

        $totalSpeedup = $totalEsMs > 0
            ? round($totalSqlMs / $totalEsMs, 1).'x'
            : 'n/a';

        $rows[] = [
            'TOTAL',
            number_format($totalSqlMs, 2, '.', ' '),
            '—',
            number_format($totalEsMs, 2, '.', ' '),
            '—',
            $totalSpeedup,
        ];

        $this->table(
            ['Scenario', 'MySQL (ms)', 'MySQL found', 'ES (ms)', 'ES found', 'Speedup'],
            $rows,
        );

        return self::SUCCESS;
    }
}
