<?php

namespace App\Http\Requests\Api;

use App\Services\Search\DTO\QuestionSearchFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'complexity' => ['sometimes', 'required', 'string', Rule::in(QuestionSearchFilter::COMPLEXITIES)],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:100'],
        ];
    }
}
