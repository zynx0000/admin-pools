<?php

use App\Http\Controllers\Api\PollStatsController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.token')->get('/v1/polls/{id}/stats', PollStatsController::class)->whereNumber('id');
