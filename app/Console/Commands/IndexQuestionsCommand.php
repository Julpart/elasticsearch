<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Services\Elasticsearch\Indices\QuestionIndexDefinition;
use App\Services\Elasticsearch\Transformers\QuestionDocumentTransformer;
use Elastic\Elasticsearch\Client;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class IndexQuestionsCommand extends Command
{
    protected $signature = 'elasticsearch:index-questions';

    protected $description = '';

    public function handle(
        Client $client,
        QuestionIndexDefinition $definition,
        QuestionDocumentTransformer $transformer,
    ): int {
        $alias = $definition->alias();
        $indexName = $definition->generateVersionedName();
        $bulkSize = max(1, (int) config('elasticsearch.bulk_size', 500));
        $total = Question::query()->count();

        $this->info("Создание индекса {$indexName}...");

        $created = false;
        $switched = false;

        try {
            $client->indices()->create([
                'index' => $indexName,
                'body' => $definition->toBody('-1'),
            ]);
            $created = true;

            $progress = $this->output->createProgressBar($total);
            $progress->start();

            $indexed = 0;

            Question::query()
                ->with(['tags:id,name', 'answers'])
                ->chunkById($bulkSize, function ($questions) use ($client, $indexName, $transformer, $progress, &$indexed): void {
                    $body = [];

                    foreach ($questions as $question) {
                        $body[] = ['index' => ['_id' => (string) $question->id]];
                        $body[] = $transformer->transform($question);
                    }

                    $response = $client->bulk([
                        'index' => $indexName,
                        'body' => $body,
                    ]);

                    if (($response['errors'] ?? false) === true) {
                        $messages = [];

                        foreach ($response['items'] as $item) {
                            $operation = reset($item);

                            if (($operation['status'] ?? 0) >= 300) {
                                $messages[] = $operation['error']['reason'] ?? json_encode($operation, JSON_UNESCAPED_UNICODE);
                            }
                        }

                        throw new RuntimeException('Ошибка индексирования: '.implode('; ', array_slice($messages, 0, 5)));
                    }

                    $indexed += $questions->count();
                    $progress->advance($questions->count());
                });

            $progress->finish();
            $this->newLine();

            $client->indices()->putSettings([
                'index' => $indexName,
                'body' => ['index' => ['refresh_interval' => '1s']],
            ]);
            $client->indices()->refresh(['index' => $indexName]);

            $previousIndices = $this->aliasedIndices($client, $alias);
            $actions = [];

            foreach ($previousIndices as $previousIndex) {
                if ($previousIndex !== $indexName) {
                    $actions[] = ['remove' => ['index' => $previousIndex, 'alias' => $alias]];
                }
            }

            $actions[] = ['add' => ['index' => $indexName, 'alias' => $alias]];

            $client->indices()->updateAliases([
                'body' => ['actions' => $actions],
            ]);
            $switched = true;

            foreach ($previousIndices as $previousIndex) {
                if ($previousIndex === $indexName) {
                    continue;
                }

                try {
                    $client->indices()->delete(['index' => $previousIndex]);
                } catch (Throwable $exception) {
                    $this->warn("Не удалось удалить старый индекс {$previousIndex}: {$exception->getMessage()}");
                }
            }

            $this->info("Проиндексировано вопросов: {$indexed}");
            $this->info("Алиас {$alias} переключён на индекс {$indexName}");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if ($created && ! $switched) {
                try {
                    $client->indices()->delete(['index' => $indexName]);
                } catch (Throwable) {
                }
            }

            $this->error("Индексирование не выполнено: {$exception->getMessage()}");

            return self::FAILURE;
        }
    }

    private function aliasedIndices(Client $client, string $alias): array
    {
        if (! $client->indices()->existsAlias(['name' => $alias])->asBool()) {
            return [];
        }

        return array_keys($client->indices()->getAlias(['name' => $alias])->asArray());
    }
}
