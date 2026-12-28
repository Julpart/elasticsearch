<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class QuestionsSeeder extends Seeder
{
    private const CHUNK_SIZE = 500;

    private const QUESTION_BATCH = 500;

    private const ANSWER_BATCH = 1000;

    private const COMMENT_BATCH = 2000;

    private const PIVOT_BATCH = 2000;

    private array $questionRows = [];

    private array $answerRows = [];

    private array $commentRows = [];

    private array $pivotRows = [];

    private array $tagRows = [];

    private array $tagIds = [];

    private int $nextTagId = 1;

    public function run(): void
    {
        $this->import(base_path('data/questions.jsonl'));
    }

    public function import(string $path): void
    {
        set_time_limit(0);

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Файл не найден или недоступен для чтения: {$path}");
        }

        $this->resetBuffers();
        $this->truncateTables();

        $now = now()->format('Y-m-d H:i:s');
        $questionsCount = 0;
        $answersCount = 0;
        $commentsCount = 0;

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Не удалось открыть файл: {$path}");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);

                if ($line === '') {
                    continue;
                }

                $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);

                $questionsCount++;
                $answersCount += count($data['answers']);
                $commentsCount += count($data['comments']);

                $this->collectQuestion($data, $now);

                foreach ($data['answers'] as $answer) {
                    $commentsCount += count($answer['comments']);
                }

                if ($this->shouldFlush()) {
                    $this->flushAll();
                }

                if ($this->command !== null && $questionsCount % 50000 === 0) {
                    $this->command->info("Обработано вопросов: {$questionsCount}");
                }
            }
        } finally {
            fclose($handle);
        }

        $this->flushAll();

        if ($this->command !== null) {
            $this->command->info(
                "Импорт завершён: вопросов {$questionsCount}, ответов {$answersCount}, комментариев {$commentsCount}, тегов ".($this->nextTagId - 1)
            );
        }
    }

    private function resetBuffers(): void
    {
        $this->questionRows = [];
        $this->answerRows = [];
        $this->commentRows = [];
        $this->pivotRows = [];
        $this->tagRows = [];
        $this->tagIds = [];
        $this->nextTagId = 1;
    }

    private function truncateTables(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach (['comments', 'question_tag', 'answers', 'questions', 'tags'] as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function collectQuestion(array $question, string $now): void
    {
        $questionId = (int) $question['id'];

        $this->questionRows[] = [
            'id' => $questionId,
            'author' => $question['author'],
            'title' => $question['title'],
            'description' => $question['description'],
            'posted_at' => $question['posted_at'],
            'view_count' => $question['view_count'],
            'subscribers_count' => $question['subscribers_count'],
            'complexity' => $question['complexity'],
            'complexity_votes' => $question['complexity_votes'],
            'created_at' => $now,
            'updated_at' => $now,
        ];

        foreach (array_unique($question['tags']) as $tagName) {
            $this->pivotRows[] = [
                'question_id' => $questionId,
                'tag_id' => $this->resolveTagId($tagName, $now),
            ];
        }

        foreach ($question['comments'] as $comment) {
            $this->commentRows[] = $this->buildCommentRow(Question::class, $questionId, $comment, $now);
        }

        foreach ($question['answers'] as $answer) {
            $answerId = (int) $answer['id'];

            $this->answerRows[] = [
                'id' => $answerId,
                'question_id' => $questionId,
                'author' => $answer['author'],
                'body' => $answer['body'],
                'posted_at' => $answer['posted_at'],
                'accepted' => (int) $answer['accepted'],
                'upvote_count' => $answer['upvote_count'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach ($answer['comments'] as $comment) {
                $this->commentRows[] = $this->buildCommentRow(Answer::class, $answerId, $comment, $now);
            }
        }
    }

    private function buildCommentRow(string $type, int $id, array $comment, string $now): array
    {
        return [
            'commentable_type' => $type,
            'commentable_id' => $id,
            'author' => $comment['author'],
            'body' => $comment['body'],
            'posted_at' => $comment['posted_at'],
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function resolveTagId(string $name, string $now): int
    {
        if (! isset($this->tagIds[$name])) {
            $id = $this->nextTagId++;

            $this->tagIds[$name] = $id;
            $this->tagRows[] = [
                'id' => $id,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $this->tagIds[$name];
    }

    private function shouldFlush(): bool
    {
        return count($this->questionRows) >= self::QUESTION_BATCH
            || count($this->answerRows) >= self::ANSWER_BATCH
            || count($this->commentRows) >= self::COMMENT_BATCH
            || count($this->pivotRows) >= self::PIVOT_BATCH;
    }

    private function flushAll(): void
    {
        $this->flushRows('questions', $this->questionRows);
        $this->flushRows('tags', $this->tagRows);
        $this->flushRows('answers', $this->answerRows);
        $this->flushRows('comments', $this->commentRows);
        $this->flushRows('question_tag', $this->pivotRows);
    }

    private function flushRows(string $table, array &$rows): void
    {
        if (empty($rows)) {
            return;
        }

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        $rows = [];
    }
}
