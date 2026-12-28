<?php

namespace App\Services\Elasticsearch\Indices;

class QuestionIndexDefinition
{
    private const DATE_FORMAT = 'strict_date_optional_time||yyyy-MM-dd HH:mm:ss||epoch_millis';

    public function __construct(
        private readonly string $aliasName,
    ) {}

    public function alias(): string
    {
        return $this->aliasName;
    }

    public function generateVersionedName(): string
    {
        return $this->aliasName.'_'.now()->format('Ymd_His');
    }

    public function settings(?string $refreshInterval = null): array
    {
        $settings = [
            'number_of_shards' => 1,
            'number_of_replicas' => 0,
            'analysis' => [
                'normalizer' => [
                    'lowercase_normalizer' => [
                        'type' => 'custom',
                        'filter' => ['lowercase'],
                    ],
                ],
                'filter' => [
                    'russian_stop' => [
                        'type' => 'stop',
                        'stopwords' => '_russian_',
                    ],
                    'russian_stemmer' => [
                        'type' => 'stemmer',
                        'language' => 'russian',
                    ],
                    'english_stemmer' => [
                        'type' => 'stemmer',
                        'language' => 'english',
                    ],
                ],
                'analyzer' => [
                    'ru_en_html' => [
                        'type' => 'custom',
                        'char_filter' => ['html_strip'],
                        'tokenizer' => 'standard',
                        'filter' => [
                            'lowercase',
                            'russian_stop',
                            'russian_stemmer',
                            'english_stemmer',
                        ],
                    ],
                ],
            ],
        ];

        if ($refreshInterval !== null) {
            $settings['refresh_interval'] = $refreshInterval;
        }

        return $settings;
    }

    public function mappings(): array
    {
        return [
            'dynamic' => 'strict',
            'properties' => [
                'id' => ['type' => 'long'],
                'title' => [
                    'type' => 'text',
                    'analyzer' => 'ru_en_html',
                ],
                'description' => [
                    'type' => 'text',
                    'analyzer' => 'ru_en_html',
                ],
                'author' => [
                    'type' => 'keyword',
                    'normalizer' => 'lowercase_normalizer',
                ],
                'tags' => ['type' => 'keyword'],
                'complexity' => ['type' => 'keyword'],
                'posted_at' => [
                    'type' => 'date',
                    'format' => self::DATE_FORMAT,
                ],
                'has_accepted_answer' => ['type' => 'boolean'],
                'answers' => [
                    'type' => 'nested',
                    'properties' => [
                        'author' => [
                            'type' => 'keyword',
                            'normalizer' => 'lowercase_normalizer',
                        ],
                        'body' => [
                            'type' => 'text',
                            'analyzer' => 'ru_en_html',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function toBody(?string $refreshInterval = null): array
    {
        return [
            'settings' => $this->settings($refreshInterval),
            'mappings' => $this->mappings(),
        ];
    }
}
