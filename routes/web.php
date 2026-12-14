<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\LinkController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\PublicPollController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'store'])->middleware('throttle:20,1')->name('admin.login.store');
Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::middleware('role:admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::get('/polls/deleted', [PollController::class, 'deleted'])->name('polls.deleted');
        Route::post('/polls/{poll}/duplicate', [PollController::class, 'duplicate'])->name('polls.duplicate');
        Route::post('/polls/{poll}/publish', [PollController::class, 'publish'])->name('polls.publish');
        Route::post('/polls/{poll}/close', [PollController::class, 'close'])->name('polls.close');
        Route::post('/polls/{id}/restore', [PollController::class, 'restore'])->name('polls.restore');
        Route::delete('/polls/{id}/force', [PollController::class, 'forceDelete'])->name('polls.force');
        Route::resource('polls', PollController::class);
        Route::resource('polls.links', LinkController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])->parameters(['links' => 'link']);
        Route::get('/polls/{poll}/responses/export', [ResponseController::class, 'export'])->name('polls.responses.export');
        Route::post('/responses/{response}/exclude', [ResponseController::class, 'exclude'])->name('responses.exclude');
        Route::resource('responses', ResponseController::class)->only(['index', 'show']);
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    });
    Route::middleware('role:admin,analyst')->get('/reports', [ResponseController::class, 'reports'])->name('reports');
});
Route::get('/{code}', [PublicPollController::class, 'show'])->where('code', '[a-z0-9]{8}')->name('public.poll');
Route::post('/{code}', [PublicPollController::class, 'submit'])->where('code', '[a-z0-9]{8}')->middleware('throttle:10,1')->name('public.poll.submit');
