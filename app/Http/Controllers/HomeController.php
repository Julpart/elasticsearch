<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuestionSearchRequest;
use App\Models\Tag;
use App\Services\Search\Contracts\QuestionSearchServiceInterface;
use App\Services\Search\DTO\QuestionSearchFilter;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly QuestionSearchServiceInterface $searchService,
    ) {}

    public function index(QuestionSearchRequest $request): View
    {
        $filter = $request->toFilter();
        $result = $this->searchService->search($filter);
        $tegsExample = Tag::query()->limit(20)->pluck('name');

        return view('home', [
            'result' => $result,
            'filter' => $filter,
            'complexities' => QuestionSearchFilter::COMPLEXITIES,
            'tegsExample' => $tegsExample,
        ]);
    }
}
