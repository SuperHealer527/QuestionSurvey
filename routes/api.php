<?php

use App\Http\Controllers\SurveyResponseController;
use Illuminate\Support\Facades\Route;

Route::post('/a/{eventLink}/responses', [SurveyResponseController::class, 'store'])
    ->middleware('throttle:survey-responses')
    ->name('api.survey-responses.store');
