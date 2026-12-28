<?php

namespace App\Services\Search\Contracts;

use App\Services\Search\DTO\QuestionSearchFilter;
use App\Services\Search\DTO\QuestionSearchResult;

interface QuestionSearchServiceInterface
{
    public function search(QuestionSearchFilter $filter): QuestionSearchResult;
}
