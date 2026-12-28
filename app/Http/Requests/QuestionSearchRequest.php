<?php

namespace App\Http\Requests;

use App\Services\Search\DTO\QuestionSearchFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'in_answers' => ['nullable', 'boolean'],
            'tag' => ['nullable', 'string', 'max:100'],
            'complexity' => ['nullable', 'string', Rule::in(QuestionSearchFilter::COMPLEXITIES)],
            'author' => ['nullable', 'string', 'max:100'],
            'answer_author' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'has_accepted' => ['nullable', Rule::in(['1', '0'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toFilter(): QuestionSearchFilter
    {
        $validated = $this->validated();

        $hasAccepted = match ($validated['has_accepted'] ?? null) {
            '1' => true,
            '0' => false,
            default => null,
        };

        return new QuestionSearchFilter(
            query: $this->cleanString($validated['q'] ?? null),
            searchInAnswers: $this->boolean('in_answers'),
            tag: $this->cleanString($validated['tag'] ?? null),
            complexity: $this->cleanString($validated['complexity'] ?? null),
            author: $this->cleanString($validated['author'] ?? null),
            answerAuthor: $this->cleanString($validated['answer_author'] ?? null),
            dateFrom: $this->cleanString($validated['date_from'] ?? null),
            dateTo: $this->cleanString($validated['date_to'] ?? null),
            hasAccepted: $hasAccepted,
            page: max(1, (int) ($validated['page'] ?? 1)),
        );
    }

    private function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
