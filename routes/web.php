<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventLinkController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ExportIndexController;
use App\Http\Controllers\PublicSurveyController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionScaleLabelController;
use App\Http\Controllers\SummaryExportController;
use App\Http\Controllers\SurveyEventController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::get('/a/{eventLink}', [PublicSurveyController::class, 'show'])->name('survey.show');
Route::get('/a/{eventLink}/thanks', [PublicSurveyController::class, 'thanks'])->name('survey.thanks');

Route::middleware('auth')->group(function (): void {
    Route::redirect('/', '/dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/exports', ExportIndexController::class)->name('exports.index');
    Route::get('/exports/answers.csv', ExportController::class)->name('exports.answers');
    Route::get('/exports/summary.csv', SummaryExportController::class)->name('exports.summary');

    Route::resource('questions', QuestionController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('/questions/{question}/scale-labels', [QuestionScaleLabelController::class, 'update'])->name('questions.scale-labels.update');
    Route::post('/questions/{question}/duplicate', [QuestionController::class, 'duplicate'])->name('questions.duplicate');
    Route::resource('survey-events', SurveyEventController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/survey-events/{survey_event}/duplicate', [SurveyEventController::class, 'duplicate'])->name('survey-events.duplicate');
    Route::post('/survey-events/{survey_event}/links', [EventLinkController::class, 'store'])->name('event-links.store');
    Route::patch('/event-links/{eventLink}/toggle', [EventLinkController::class, 'toggle'])->name('event-links.toggle');
    Route::post('/event-links/{eventLink}/reissue', [EventLinkController::class, 'reissue'])->name('event-links.reissue');
    Route::get('/event-links/{eventLink}/qr', QrCodeController::class)->name('event-links.qr');
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('/organization/settings', [UserController::class, 'updateOrganizationSettings'])->name('organization.settings.update');
});
