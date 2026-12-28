<?php

use App\Http\Controllers\Api\ElasticsearchHealthController;
use App\Http\Controllers\Api\QuestionController;
use Illuminate\Support\Facades\Route;

Route::get('health/elasticsearch', ElasticsearchHealthController::class);
Route::apiResource('questions', QuestionController::class)->only(['store', 'update', 'destroy']);
