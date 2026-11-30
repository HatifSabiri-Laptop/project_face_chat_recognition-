<?php

use App\Http\Controllers\Api\BimodalIngestionController;
use Illuminate\Support\Facades\Route;

Route::middleware('ingestion.key')->group(function () {
    Route::post('/sessions/{session}/face-logs', [BimodalIngestionController::class, 'storeFaceLog']);
    Route::post('/sessions/{session}/chat-logs', [BimodalIngestionController::class, 'storeChatLog']);
    Route::get('/sessions/{session}/summary', [BimodalIngestionController::class, 'sessionSummary']);
});