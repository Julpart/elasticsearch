<?php

namespace App\Services\Search;

use App\Models\Question;
use App\Services\Search\Contracts\QuestionSearchServiceInterface;
use App\Services\Search\DTO\QuestionSearchFilter;
use App\Services\Search\DTO\QuestionSearchResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class SqlQuestionSearchService implements QuestionSearchServiceInterface
{
    public function search(QuestionSearchFilter $filter): QuestionSearchResult
    {
        $startedAt = hrtime(true);

        $baseQuery = Question::query();
        $this->applyFilters($baseQuery, $filter);

        $total = (clone $baseQuery)->count();

        $ids = (clone $baseQuery)
            ->select('questions.id')
            ->orderByDesc('questions.posted_at')
            ->orderByDesc('questions.id')
            ->forPage($filter->page, $filter->perPage)
            ->pluck('questions.id')
            ->all();

        $items = empty($ids)
            ? collect()
            : Question::query()
                ->whereIn('id', $ids)
                ->with([
                    'tags:id,name',
                    'comments',
                    'answers',
                    'answers.comments',
                ])
                ->get();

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
            engine: 'MySQL',
        );
    }

    private function applyFilters(Builder $query, QuestionSearchFilter $filter): void
    {
        $answerAuthorLike = $filter->answerAuthor !== null
            ? '%'.$this->escapeLike($filter->answerAuthor).'%'
            : null;

        if ($filter->query !== null) {
            $like = '%'.$this->escapeLike($filter->query).'%';

            $query->where(function (Builder $nested) use ($like, $filter, $answerAuthorLike): void {
                $nested->where('questions.title', 'like', $like)
                    ->orWhere('questions.description', 'like', $like);

                if ($filter->searchInAnswers) {
                    $nested->orWhereExists(function ($subQuery) use ($like, $answerAuthorLike): void {
                        $subQuery->selectRaw('1')
                            ->from('answers')
                            ->whereColumn('answers.question_id', 'questions.id')
                            ->where('answers.body', 'like', $like);

                        if ($answerAuthorLike !== null) {
                            $subQuery->where('answers.author', 'like', $answerAuthorLike);
                        }
                    });
                }
            });
        }

        if ($answerAuthorLike !== null) {
            $query->whereExists(function ($subQuery) use ($answerAuthorLike): void {
                $subQuery->selectRaw('1')
                    ->from('answers')
                    ->whereColumn('answers.question_id', 'questions.id')
                    ->where('answers.author', 'like', $answerAuthorLike);
            });
        }

        if ($filter->tag !== null) {
            $query->whereExists(function ($subQuery) use ($filter): void {
                $subQuery->selectRaw('1')
                    ->from('question_tag')
                    ->join('tags', 'tags.id', '=', 'question_tag.tag_id')
                    ->whereColumn('question_tag.question_id', 'questions.id')
                    ->where('tags.name', $filter->tag);
            });
        }

        if ($filter->complexity !== null) {
            $query->where('questions.complexity', $filter->complexity);
        }

        if ($filter->author !== null) {
            $query->where('questions.author', 'like', '%'.$this->escapeLike($filter->author).'%');
        }

        if ($filter->dateFrom !== null) {
            $query->where('questions.posted_at', '>=', $filter->dateFrom.' 00:00:00');
        }

        if ($filter->dateTo !== null) {
            $query->where('questions.posted_at', '<=', $filter->dateTo.' 23:59:59');
        }

        if ($filter->hasAccepted !== null) {
            $method = $filter->hasAccepted ? 'whereExists' : 'whereNotExists';

            $query->{$method}(function ($subQuery): void {
                $subQuery->selectRaw('1')
                    ->from('answers')
                    ->whereColumn('answers.question_id', 'questions.id')
                    ->where('answers.accepted', true);
            });
        }
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
