<?php

namespace App\Services\Elasticsearch;

use App\Models\Question;
use App\Services\Elasticsearch\Indices\QuestionIndexDefinition;
use Elastic\Elasticsearch\Client;
use Psr\Log\LoggerInterface;
use Throwable;

class ElasticsearchHealthService
{
    public function __construct(
        private readonly Client $client,
        private readonly QuestionIndexDefinition $definition,
        private readonly LoggerInterface $logger,
        private readonly bool $enabled = true,
        private readonly bool $fallbackEnabled = true,
    ) {}

    public function check(): array
    {
        $startedAt = hrtime(true);
        $alias = $this->definition->alias();
        $mysqlCount = Question::query()->count();

        $report = [
            'status' => 'ok',
            'enabled' => $this->enabled,
            'fallback_enabled' => $this->fallbackEnabled,
            'cluster_status' => null,
            'latency_ms' => null,
            'alias' => $alias,
            'alias_exists' => false,
            'indices' => [],
            'mysql_questions' => $mysqlCount,
            'es_questions' => null,
            'sync_diff' => null,
            'error' => null,
        ];

        try {
            $health = $this->client->cluster()->health()->asArray();
            $report['cluster_status'] = $health['status'] ?? null;

            $aliasExists = $this->client->indices()->existsAlias(['name' => $alias])->asBool();
            $report['alias_exists'] = $aliasExists;

            if ($aliasExists) {
                $report['indices'] = array_keys(
                    $this->client->indices()->getAlias(['name' => $alias])->asArray(),
                );

                $esCount = (int) ($this->client->count(['index' => $alias])->asArray()['count'] ?? 0);
                $report['es_questions'] = $esCount;
                $report['sync_diff'] = $mysqlCount - $esCount;
            }

            $report['latency_ms'] = round((hrtime(true) - $startedAt) / 1_000_000, 2);

            if (! $aliasExists || $report['cluster_status'] === 'red') {
                $report['status'] = 'degraded';
            }
        } catch (Throwable $exception) {
            $report['status'] = 'down';
            $report['latency_ms'] = round((hrtime(true) - $startedAt) / 1_000_000, 2);
            $report['error'] = $exception->getMessage();

            $this->logger->error('Elasticsearch health check failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }

        return $report;
    }
}
