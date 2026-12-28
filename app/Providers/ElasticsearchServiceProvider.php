<?php

namespace App\Providers;

use App\Services\Elasticsearch\ElasticsearchHealthService;
use App\Services\Elasticsearch\Indices\QuestionIndexDefinition;
use App\Services\Search\Contracts\QuestionSearchServiceInterface;
use App\Services\Search\ElasticsearchQuestionSearchService;
use App\Services\Search\FallbackQuestionSearchService;
use App\Services\Search\SqlQuestionSearchService;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class ElasticsearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Client::class, function (): Client {
            $config = (array) config('elasticsearch', []);
            $scheme = (string) ($config['scheme'] ?? 'http');
            $host = (string) ($config['host'] ?? 'elasticsearch');
            $port = (int) ($config['port'] ?? 9200);

            return ClientBuilder::create()
                ->setHosts(["{$scheme}://{$host}:{$port}"])
                ->setRetries((int) ($config['retries'] ?? 1))
                ->setHttpClientOptions([
                    'timeout' => (float) ($config['timeout'] ?? 3.0),
                    'connect_timeout' => (float) ($config['connect_timeout'] ?? 1.0),
                ])
                ->build();
        });

        $this->app->singleton(QuestionIndexDefinition::class, function (): QuestionIndexDefinition {
            $index = (string) config('elasticsearch.indices.questions', 'questions');

            return new QuestionIndexDefinition($index);
        });

        $this->app->singleton(FallbackQuestionSearchService::class, function (Application $app): FallbackQuestionSearchService {
            $config = (array) config('elasticsearch', []);
            $logChannel = (string) ($config['log_channel'] ?? 'elasticsearch');

            return new FallbackQuestionSearchService(
                elasticsearch: $app->make(ElasticsearchQuestionSearchService::class),
                sql: $app->make(SqlQuestionSearchService::class),
                logger: Log::channel($logChannel),
                enabled: (bool) ($config['enabled'] ?? true),
                fallbackEnabled: (bool) ($config['fallback']['enabled'] ?? true),
            );
        });

        $this->app->singleton(ElasticsearchHealthService::class, function (Application $app): ElasticsearchHealthService {
            $config = (array) config('elasticsearch', []);
            $logChannel = (string) ($config['log_channel'] ?? 'elasticsearch');

            return new ElasticsearchHealthService(
                client: $app->make(Client::class),
                definition: $app->make(QuestionIndexDefinition::class),
                logger: Log::channel($logChannel),
                enabled: (bool) ($config['enabled'] ?? true),
                fallbackEnabled: (bool) ($config['fallback']['enabled'] ?? true),
            );
        });

        $this->app->bind(QuestionSearchServiceInterface::class, FallbackQuestionSearchService::class);
    }
}
