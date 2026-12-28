<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateQuestionRequest;
use App\Jobs\DeleteQuestionJob;
use App\Jobs\IndexQuestionJob;
use App\Models\Question;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class QuestionController extends Controller
{
    public function store(): JsonResponse
    {
        $question = Question::factory()->create();
        $question->load(['tags', 'answers']);

        IndexQuestionJob::dispatch($question->id);

        return response()->json($question, 201);
    }

    public function update(UpdateQuestionRequest $request, Question $question): JsonResponse
    {
        $data = $request->validated();
        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        $question->fill($data)->save();

        if ($tags !== null) {
            $tagIds = collect($tags)
                ->map(fn (string $name): int => Tag::query()->firstOrCreate(['name' => $name])->id)
                ->all();

            $question->tags()->sync($tagIds);
        }

        $question->load(['tags', 'answers']);

        IndexQuestionJob::dispatch($question->id);

        return response()->json($question);
    }

    public function destroy(Question $question): Response
    {
        $questionId = $question->id;
        $question->delete();

        DeleteQuestionJob::dispatch($questionId);

        return response()->noContent();
    }
}
