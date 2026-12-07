<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
            ->when(! $user->hasRole('admin'), fn($q) => $q->where('lecturer_id', $user->id))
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
            ->whereHas('user', fn($q) => $q->role('student'))
            ->get();

        $chatLogs = ChatSentimentLog::with(['user', 'learningSession'])
            ->whereIn('learning_session_id', $targetSessionIds)
            ->whereHas('user', fn($q) => $q->role('student'))
            ->get();

        // Emotion counts (ordered consistently for charts)
        $emotionLabels = ['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'];
        $emotionCountsMap = $faceLogs->countBy('emotion');
        $emotionData = collect($emotionLabels)->map(fn($e) => $emotionCountsMap->get($e, 0))->values();

        // Sentiment counts
        $sentimentLabels = ['positive', 'neutral', 'negative'];
        $sentimentCountsMap = $chatLogs->countBy('sentiment');
        $sentimentData = collect($sentimentLabels)->map(fn($s) => $sentimentCountsMap->get($s, 0))->values();

        // Weighted Bimodal Engagement Score (0 - 100%)
        $faceScore = $faceLogs->isNotEmpty()
            ? $faceLogs->avg(fn($log) => self::FACE_WEIGHTS[$log->emotion] ?? 0.5) * 100
            : null;

        $chatScore = $chatLogs->isNotEmpty()
            ? $chatLogs->avg(fn($log) => self::CHAT_WEIGHTS[$log->sentiment] ?? 0.5) * 100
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

        // Per-session trend comparison (students only)
        $sessionsForTrend = LearningSession::with([
            'facialExpressionLogs' => fn($q) => $q->whereHas('user', fn($u) => $u->role('student')),
            'chatSentimentLogs' => fn($q) => $q->whereHas('user', fn($u) => $u->role('student')),
        ])
            ->whereIn('id', $sessions->pluck('id'))
            ->orderBy('started_at')
            ->get();

        $trendLabels = [];
        $trendFaceScores = [];
        $trendChatScores = [];

        foreach ($sessionsForTrend as $session) {
            $trendLabels[] = str($session->title)->limit(24)->toString();

            $sFace = $session->facialExpressionLogs->isNotEmpty()
                ? round($session->facialExpressionLogs->avg(fn($l) => self::FACE_WEIGHTS[$l->emotion] ?? 0.5) * 100, 1)
                : 0;

            $sChat = $session->chatSentimentLogs->isNotEmpty()
                ? round($session->chatSentimentLogs->avg(fn($l) => self::CHAT_WEIGHTS[$l->sentiment] ?? 0.5) * 100, 1)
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
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();

        $allowedCourseIds = Course::query()
            ->when(! $user->hasRole('admin'), fn($q) => $q->where('lecturer_id', $user->id))
            ->pluck('id');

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

        $faceLogs = FacialExpressionLog::with(['user', 'learningSession.course'])
            ->whereIn('learning_session_id', $targetSessionIds)
            ->whereHas('user', fn($q) => $q->role('student'))
            ->orderBy('recorded_at')
            ->get();

        $chatLogs = ChatSentimentLog::with(['user', 'learningSession.course'])
            ->whereIn('learning_session_id', $targetSessionIds)
            ->whereHas('user', fn($q) => $q->role('student'))
            ->orderBy('sent_at')
            ->get();

        $rows = collect();

        foreach ($faceLogs as $log) {
            $rows->push([
                'timestamp' => Carbon::parse($log->recorded_at)->format('Y-m-d H:i:s'),
                'course_code' => $log->learningSession->course->code,
                'session_title' => $log->learningSession->title,
                'session_status' => ucfirst($log->learningSession->status),
                'modality' => 'Facial Expression',
                'student_name' => $log->user->name,
                'student_email' => $log->user->email,
                'label' => ucfirst($log->emotion),
                'confidence' => number_format($log->confidence * 100, 1) . '%',
                'message' => '-',
            ]);
        }

        foreach ($chatLogs as $log) {
            $rows->push([
                'timestamp' => Carbon::parse($log->sent_at)->format('Y-m-d H:i:s'),
                'course_code' => $log->learningSession->course->code,
                'session_title' => $log->learningSession->title,
                'session_status' => ucfirst($log->learningSession->status),
                'modality' => 'Chat Sentiment',
                'student_name' => $log->user->name,
                'student_email' => $log->user->email,
                'label' => ucfirst($log->sentiment),
                'confidence' => number_format($log->confidence * 100, 1) . '%',
                'message' => $log->message,
            ]);
        }

        $sortedRows = $rows->sortBy('timestamp')->values();
        $filename = 'bimodal-analytics-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($sortedRows) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel displays characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Timestamp',
                'Course Code',
                'Session Title',
                'Session Status',
                'Modality',
                'Student Name',
                'Student Email',
                'Detected Label',
                'Confidence',
                'Chat Message',
            ]);

            foreach ($sortedRows as $row) {
                fputcsv($handle, array_values($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
