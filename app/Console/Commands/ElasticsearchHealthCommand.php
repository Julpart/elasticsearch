<?php

namespace App\Console\Commands;

use App\Services\Elasticsearch\ElasticsearchHealthService;
use Illuminate\Console\Command;

class ElasticsearchHealthCommand extends Command
{
    protected $signature = 'elasticsearch:health';

    protected $description = '';

    public function handle(ElasticsearchHealthService $healthService): int
    {
        $report = $healthService->check();

        $rows = [
            ['Status', strtoupper((string) $report['status'])],
            ['Enabled', $report['enabled'] ? 'yes' : 'no'],
            ['Fallback enabled', $report['fallback_enabled'] ? 'yes' : 'no'],
            ['Cluster status', (string) ($report['cluster_status'] ?? 'n/a')],
            ['Latency', $report['latency_ms'] !== null ? $report['latency_ms'].' ms' : 'n/a'],
            ['Alias', $report['alias'].' ('.($report['alias_exists'] ? 'exists' : 'missing').')'],
            ['Indices', ! empty($report['indices']) ? implode(', ', $report['indices']) : 'none'],
            ['MySQL questions', number_format((int) $report['mysql_questions'], 0, '.', ' ')],
            ['ES questions', $report['es_questions'] !== null ? number_format((int) $report['es_questions'], 0, '.', ' ') : 'n/a'],
            ['Sync diff (MySQL - ES)', $report['sync_diff'] !== null ? (string) $report['sync_diff'] : 'n/a'],
        ];

        if ($report['error'] !== null) {
            $rows[] = ['Error', (string) $report['error']];
        }

        $this->table(['Metric', 'Value'], $rows);

        return $report['status'] === 'down' ? self::FAILURE : self::SUCCESS;
    }
}
