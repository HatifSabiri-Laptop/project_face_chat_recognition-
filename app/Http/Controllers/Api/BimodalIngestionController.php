<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LearningSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BimodalIngestionController extends Controller
{
    public function storeFaceLog(Request $request, LearningSession $session): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'emotion' => ['required', 'string', 'in:happy,neutral,surprised,sad,angry,fear,disgust'],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $log = $session->facialExpressionLogs()->create([
            'user_id' => $validated['user_id'],
            'emotion' => $validated['emotion'],
            'confidence' => $validated['confidence'],
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        return response()->json([
            'message' => 'Facial expression log recorded.',
            'data' => $log,
        ], 201);
    }

    public function storeChatLog(Request $request, LearningSession $session): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
            'sentiment' => ['required', 'string', 'in:positive,neutral,negative'],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'sent_at' => ['nullable', 'date'],
        ]);

        $log = $session->chatSentimentLogs()->create([
            'user_id' => $validated['user_id'],
            'message' => $validated['message'],
            'sentiment' => $validated['sentiment'],
            'confidence' => $validated['confidence'],
            'sent_at' => $validated['sent_at'] ?? now(),
        ]);

        return response()->json([
            'message' => 'Chat sentiment log recorded.',
            'data' => $log,
        ], 201);
    }

    public function sessionSummary(LearningSession $session): JsonResponse
    {
        $session->loadCount(['facialExpressionLogs', 'chatSentimentLogs']);

        $emotions = $session->facialExpressionLogs()
            ->selectRaw('emotion, COUNT(*) as total')
            ->groupBy('emotion')
            ->pluck('total', 'emotion');

        $sentiments = $session->chatSentimentLogs()
            ->selectRaw('sentiment, COUNT(*) as total')
            ->groupBy('sentiment')
            ->pluck('total', 'sentiment');

        return response()->json([
            'session_id' => $session->id,
            'title' => $session->title,
            'status' => $session->status,
            'total_face_logs' => $session->facial_expression_logs_count,
            'total_chat_logs' => $session->chat_sentiment_logs_count,
            'emotions' => $emotions,
            'sentiments' => $sentiments,
        ]);
    }
}