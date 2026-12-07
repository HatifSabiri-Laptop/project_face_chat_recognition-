<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use App\Models\Course;
use App\Models\LearningSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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

    private const NEGATIVE_EMOTIONS = ['sad', 'angry', 'fear', 'disgust'];

    public function index(Request $request, ?LearningSession $session = null): View
    {
        $user = $request->user();

        $allowedCourseIds = Course::query()
            ->when(! $user->hasRole('admin'), fn($q) => $q->where('lecturer_id', $user->id))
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

    /**
     * Save a lecturer/admin announcement or targeted reply without counting it in student sentiment metrics.
     */
    public function storeChat(Request $request, LearningSession $session): JsonResponse
    {
        $this->authorizeSession($request, $session);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'reply_to_id' => ['nullable', 'integer', 'exists:chat_sentiment_logs,id'],
        ]);

        $parentChat = null;
        if (! empty($validated['reply_to_id'])) {
            $parentChat = $session->chatSentimentLogs()
                ->with('user')
                ->find($validated['reply_to_id']);
        }

        $log = $session->chatSentimentLogs()->create([
            'user_id' => $request->user()->id,
            'reply_to_id' => $parentChat?->id,
            'message' => $validated['message'],
            'sentiment' => 'neutral',
            'confidence' => 1.0000,
            'sent_at' => now(),
        ]);

        return response()->json([
            'message' => 'Reply sent.',
            'log' => [
                'id' => $log->id,
                'user_name' => $request->user()->name,
                'is_staff' => true,
                'message' => $log->message,
                'sentiment' => $log->sentiment,
                'confidence' => 100.0,
                'time' => Carbon::parse($log->sent_at)->format('H:i:s'),
                'reply_to' => $parentChat ? [
                    'id' => $parentChat->id,
                    'user_name' => $parentChat->user?->name ?? 'Student',
                    'message' => Str::limit($parentChat->message, 90),
                ] : null,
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
        $studentFaceLogs = $session->facialExpressionLogs()
            ->with('user')
            ->whereHas('user', fn($q) => $q->role('student'))
            ->get();

        $studentChatLogs = $session->chatSentimentLogs()
            ->with('user')
            ->whereHas('user', fn($q) => $q->role('student'))
            ->orderByDesc('sent_at')
            ->get();

        $allRecentChats = $session->chatSentimentLogs()
            ->with(['user.roles', 'replyTo.user'])
            ->orderByDesc('sent_at')
            ->take(25)
            ->get();

        $faceScore = $studentFaceLogs->isNotEmpty()
            ? $studentFaceLogs->avg(fn($l) => self::FACE_WEIGHTS[$l->emotion] ?? 0.5) * 100
            : null;

        $chatScore = $studentChatLogs->isNotEmpty()
            ? $studentChatLogs->avg(fn($l) => self::CHAT_WEIGHTS[$l->sentiment] ?? 0.5) * 100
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
        $groupedEmotions = $studentFaceLogs->countBy('emotion');
        foreach ($emotionLabels as $label) {
            $emotionCounts[$label] = (int) $groupedEmotions->get($label, 0);
        }

        $sentimentLabels = ['positive', 'neutral', 'negative'];
        $sentimentCounts = [];
        $groupedSentiments = $studentChatLogs->countBy('sentiment');
        foreach ($sentimentLabels as $label) {
            $sentimentCounts[$label] = (int) $groupedSentiments->get($label, 0);
        }

       $studentStatuses =$studentFaceLogs
            ->groupBy('user_id')
            ->map(function ($logs) use ($session) {$latest = $logs->sortByDesc('recorded_at')->first();$recordedAt = Carbon::parse($latest->recorded_at);$camOffAt = (int) Cache::get("session_{$session->id}_cam_off_{$latest->user_id}", 0);
                $explicitlyStopped = $camOffAt >=$recordedAt->timestamp;
                $isOnline = ! $explicitlyStopped &&$recordedAt->greaterThanOrEqualTo(now()->subSeconds(8));

                return [
                    'user_id' => $latest->user_id,
                    'user_name' => $latest->user->name,
                    'emotion' => $latest->emotion,
                    'confidence' => round($latest->confidence * 100, 1), 'total_logs' =>$logs->count(),
                    'is_online' => $isOnline,
                    'is_alert' => $isOnline && in_array($latest->emotion, self::NEGATIVE_EMOTIONS, true),
                    'last_seen' => $isOnline ? $recordedAt->diffForHumans() : 'Camera off',
                    'timestamp' => $recordedAt->timestamp,
                ];
            })
            ->sortByDesc(fn($s) => [$s['is_online'] ? 1 : 0, $s['is_alert'] ? 1 : 0, $s['timestamp']])
            ->values();

        $onlineCount = $studentStatuses->where('is_online', true)->count();
        $alertCount = $studentStatuses->where('is_alert', true)->count();

        $recentChats = $allRecentChats->reverse()->values()->map(function ($chat) {
            $isStaff = ! $chat->user->hasRole('student');

            return [
                'id' => $chat->id,
                'user_name' => $chat->user->name,
                'is_staff' => $isStaff,
                'message' => $chat->message,
                'sentiment' => $chat->sentiment,
                'confidence' => round($chat->confidence * 100, 1),
                'time' => Carbon::parse($chat->sent_at)->format('H:i:s'),
                'reply_to' => $chat->replyTo ? [
                    'id' => $chat->replyTo->id,
                    'user_name' => $chat->replyTo->user?->name ?? 'Student',
                    'message' => Str::limit($chat->replyTo->message, 90),
                ] : null,
            ];
        });

        return [
            'bimodal_score' => $bimodalScore,
            'face_score' => $faceScore !== null ? round($faceScore, 1) : 0.0,
            'chat_score' => $chatScore !== null ? round($chatScore, 1) : 0.0,
            'total_face_logs' => $studentFaceLogs->count(),
            'total_chat_logs' => $studentChatLogs->count(),
            'students_monitored' => $studentStatuses->count(),
            'students_online' => $onlineCount,
            'students_alert' => $alertCount,
            'emotions' => $emotionCounts,
            'sentiments' => $sentimentCounts,
            'student_statuses' => $studentStatuses,
            'recent_chats' => $recentChats,
        ];
    }
}
