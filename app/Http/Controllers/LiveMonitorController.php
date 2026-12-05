<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\LearningSession;
use App\Services\ChatSentimentAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LiveMonitorController extends Controller
{
    private const FACE_WEIGHTS = [
        'happy' => 1.0,
        'surprised' => 0.85,
        'neutral' => 0.65,
        'sad' => 0.20,
        'fear' => 0.15,
        'angry' => 0.10,
        'disgust' => 0.10,
    ];

    private const CHAT_WEIGHTS = [
        'positive' => 1.0,
        'neutral' => 0.60,
        'negative' => 0.15,
    ];

    public function index(Request $request, ?LearningSession $session = null): View
    {
        $user = $request->user();

        $allowedCourseIds = Course::query()
            ->when(! $user->hasRole('admin'), fn ($q) => $q->where('lecturer_id', $user->id))
            ->pluck('id');

        $activeSessions = LearningSession::with('course')
            ->whereIn('course_id', $allowedCourseIds)
            ->where('status', 'active')
            ->orderByDesc('started_at')
            ->get();

        if ($session) {
            abort_unless($allowedCourseIds->contains($session->course_id), 403);
            $session->load('course.lecturer');
        } else {
            $session = $activeSessions->first();
        }

        $initialStats = $session ? $this->buildSessionStats($session) : null;

        return view('live-monitor.index', compact('activeSessions', 'session', 'initialStats'));
    }

    public function storeFace(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);

        $validated = $request->validate([
            'emotion' => ['required', 'string', 'in:happy,neutral,surprised,sad,angry,fear,disgust'],
            'confidence' => ['required', 'numeric', 'between:0,1'],
        ]);

        $log = $session->facialExpressionLogs()->create([
            'user_id' => $request->user()->id,
            'emotion' => $validated['emotion'],
            'confidence' => $validated['confidence'],
            'recorded_at' => now(),
        ]);

        return response()->json([
            'message' => 'Facial expression logged.',
            'log' => $log,
            'stats' => $this->buildSessionStats($session),
        ], 201);
    }

    public function storeChat(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

     [$sentiment, $confidence] = (new ChatSentimentAnalyzer())->analyze($validated['message']);

        $log = $session->chatSentimentLogs()->create([
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
            'sentiment' => $sentiment,
            'confidence' => $confidence,
            'sent_at' => now(),
        ]);

        return response()->json([
            'message' => 'Chat sentiment logged.',
            'log' => [
                'id' => $log->id,
                'user_name' => $request->user()->name,
                'message' => $log->message,
                'sentiment' => $log->sentiment,
                'confidence' => round($log->confidence * 100, 1),
                'time' => Carbon::parse($log->sent_at)->format('H:i:s'),
            ],
            'stats' => $this->buildSessionStats($session),
        ], 201);
    }

    public function stats(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);

        return response()->json($this->buildSessionStats($session));
    }

    private function authorizeSession(Request $request, LearningSession $session): void
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin') || $session->course->lecturer_id === $user->id,
            403
        );
    }

    private function buildSessionStats(LearningSession $session): array
    {
        $faceLogs = $session->facialExpressionLogs()->with('user')->get();
        $chatLogs = $session->chatSentimentLogs()->with('user')->orderByDesc('sent_at')->get();

        $faceScore = $faceLogs->isNotEmpty()
            ? $faceLogs->avg(fn ($l) => self::FACE_WEIGHTS[$l->emotion] ?? 0.5) * 100
            : null;

        $chatScore = $chatLogs->isNotEmpty()
            ? $chatLogs->avg(fn ($l) => self::CHAT_WEIGHTS[$l->sentiment] ?? 0.5) * 100
            : null;

        if ($faceScore !== null && $chatScore !== null) {
            $bimodalScore = round(($faceScore * 0.5) + ($chatScore * 0.5), 1);
        } elseif ($faceScore !== null) {
            $bimodalScore = round($faceScore, 1);
        } elseif ($chatScore !== null) {
            $bimodalScore = round($chatScore, 1);
        } else {
            $bimodalScore = 0.0;
        }

        $emotionLabels = ['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'];
        $emotionCounts = [];
        $groupedEmotions = $faceLogs->countBy('emotion');
        foreach ($emotionLabels as $label) {
            $emotionCounts[$label] = (int) $groupedEmotions->get($label, 0);
        }

        $sentimentLabels = ['positive', 'neutral', 'negative'];
        $sentimentCounts = [];
        $groupedSentiments = $chatLogs->countBy('sentiment');
        foreach ($sentimentLabels as $label) {
            $sentimentCounts[$label] = (int) $groupedSentiments->get($label, 0);
        }

        $recentChats = $chatLogs->take(20)->reverse()->values()->map(fn ($chat) => [
            'id' => $chat->id,
            'user_name' => $chat->user->name,
            'message' => $chat->message,
            'sentiment' => $chat->sentiment,
            'confidence' => round($chat->confidence * 100, 1),
            'time' => Carbon::parse($chat->sent_at)->format('H:i:s'),
        ]);

        return [
            'bimodal_score' => $bimodalScore,
            'face_score' => $faceScore !== null ? round($faceScore, 1) : 0.0,
            'chat_score' => $chatScore !== null ? round($chatScore, 1) : 0.0,
            'total_face_logs' => $faceLogs->count(),
            'total_chat_logs' => $chatLogs->count(),
            'emotions' => $emotionCounts,
            'sentiments' => $sentimentCounts,
            'recent_chats' => $recentChats,
        ];
    }

    /**
     * @return array{0: string, 1: float}
     */

}