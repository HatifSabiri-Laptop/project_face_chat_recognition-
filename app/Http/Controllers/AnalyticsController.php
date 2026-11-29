<?php

namespace App\Http\Controllers;

use App\Models\ChatSentimentLog;
use App\Models\Course;
use App\Models\FacialExpressionLog;
use App\Models\LearningSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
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

    public function index(Request $request): View
    {
        $user = $request->user();

        $courses = Course::query()
            ->when(! $user->hasRole('admin'), fn ($q) => $q->where('lecturer_id', $user->id))
            ->orderBy('code')
            ->get();

        $allowedCourseIds = $courses->pluck('id');

        $selectedCourseId = $request->integer('course_id') ?: null;
        if ($selectedCourseId && ! $allowedCourseIds->contains($selectedCourseId)) {
            $selectedCourseId = null;
        }

        $sessions = LearningSession::query()
            ->whereIn('course_id', $selectedCourseId ? [$selectedCourseId] : $allowedCourseIds)
            ->orderBy('started_at')
            ->get();

        $selectedSessionId = $request->integer('session_id') ?: null;
        if ($selectedSessionId && ! $sessions->pluck('id')->contains($selectedSessionId)) {
            $selectedSessionId = null;
        }

        $targetSessionIds = $selectedSessionId
            ? collect([$selectedSessionId])
            : $sessions->pluck('id');

        $faceLogs = FacialExpressionLog::with(['user', 'learningSession'])
            ->whereIn('learning_session_id', $targetSessionIds)
            ->get();

        $chatLogs = ChatSentimentLog::with(['user', 'learningSession'])
            ->whereIn('learning_session_id', $targetSessionIds)
            ->get();

        // Emotion counts (ordered consistently for charts)
        $emotionLabels = ['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'];
        $emotionCountsMap = $faceLogs->countBy('emotion');
        $emotionData = collect($emotionLabels)->map(fn ($e) => $emotionCountsMap->get($e, 0))->values();

        // Sentiment counts
        $sentimentLabels = ['positive', 'neutral', 'negative'];
        $sentimentCountsMap = $chatLogs->countBy('sentiment');
        $sentimentData = collect($sentimentLabels)->map(fn ($s) => $sentimentCountsMap->get($s, 0))->values();

        // Weighted Bimodal Engagement Score (0 - 100%)
        $faceScore = $faceLogs->isNotEmpty()
            ? $faceLogs->avg(fn ($log) => self::FACE_WEIGHTS[$log->emotion] ?? 0.5) * 100
            : null;

        $chatScore = $chatLogs->isNotEmpty()
            ? $chatLogs->avg(fn ($log) => self::CHAT_WEIGHTS[$log->sentiment] ?? 0.5) * 100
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

        // Per-session trend comparison
        $sessionsForTrend = LearningSession::with(['facialExpressionLogs', 'chatSentimentLogs'])
            ->whereIn('id', $sessions->pluck('id'))
            ->orderBy('started_at')
            ->get();

        $trendLabels = [];
        $trendFaceScores = [];
        $trendChatScores = [];

        foreach ($sessionsForTrend as $session) {
            $trendLabels[] = str($session->title)->limit(24)->toString();

            $sFace = $session->facialExpressionLogs->isNotEmpty()
                ? round($session->facialExpressionLogs->avg(fn ($l) => self::FACE_WEIGHTS[$l->emotion] ?? 0.5) * 100, 1)
                : 0;

            $sChat = $session->chatSentimentLogs->isNotEmpty()
                ? round($session->chatSentimentLogs->avg(fn ($l) => self::CHAT_WEIGHTS[$l->sentiment] ?? 0.5) * 100, 1)
                : 0;

            $trendFaceScores[] = $sFace;
            $trendChatScores[] = $sChat;
        }

        // Disengagement / Attention alerts
        $negativeChats = $chatLogs
            ->where('sentiment', 'negative')
            ->sortByDesc('sent_at')
            ->take(5);

        $negativeFaces = $faceLogs
            ->whereIn('emotion', ['sad', 'angry', 'fear', 'disgust'])
            ->sortByDesc('recorded_at')
            ->take(5);

        $avgConfidence = collect()
            ->merge($faceLogs->pluck('confidence'))
            ->merge($chatLogs->pluck('confidence'))
            ->avg();

        return view('analytics.index', [
            'courses' => $courses,
            'sessions' => $sessions,
            'selectedCourseId' => $selectedCourseId,
            'selectedSessionId' => $selectedSessionId,
            'totalSessions' => $targetSessionIds->count(),
            'totalFaceLogs' => $faceLogs->count(),
            'totalChatLogs' => $chatLogs->count(),
            'bimodalScore' => $bimodalScore,
            'faceScore' => $faceScore !== null ? round($faceScore, 1) : 0.0,
            'chatScore' => $chatScore !== null ? round($chatScore, 1) : 0.0,
            'avgConfidence' => $avgConfidence ? round($avgConfidence * 100, 1) : 0.0,
            'emotionLabels' => array_map('ucfirst', $emotionLabels),
            'emotionData' => $emotionData,
            'sentimentLabels' => array_map('ucfirst', $sentimentLabels),
            'sentimentData' => $sentimentData,
            'trendLabels' => $trendLabels,
            'trendFaceScores' => $trendFaceScores,
            'trendChatScores' => $trendChatScores,
            'negativeChats' => $negativeChats,
            'negativeFaces' => $negativeFaces,
        ]);
    }
}