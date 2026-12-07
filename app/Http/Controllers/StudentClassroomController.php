<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Services\ChatSentimentAnalyzer;
use Illuminate\Support\Carbon;
use App\Models\LearningSession;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
class StudentClassroomController extends Controller
{
    public function index(): View
    {
        $sessions = LearningSession::with('course.lecturer')
            ->whereIn('status', ['active', 'scheduled'])
            ->orderBy('status') // 'active' comes before 'scheduled'
            ->orderBy('started_at')
            ->get();

        return view('classroom.index', compact('sessions'));
    }

    public function show(Request $request, LearningSession $session): View
    {
        abort_unless($session->status === 'active', 403, 'This learning session is not currently active.');

        $session->load([
            'course.lecturer',
            'chatSentimentLogs' => fn($q) => $q->with('user')->orderBy('sent_at'),
        ]);

        $myFaceLogs = $session->facialExpressionLogs()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('recorded_at')
            ->take(8)
            ->get();

        return view('classroom.show', compact('session', 'myFaceLogs'));
    }
    public function cameraOff(Request $request, LearningSession $session): \Illuminate\Http\JsonResponse
{
    Cache::put(
        "session_{$session->id}_cam_off_{$request->user()->id}",
        now()->timestamp,
        300
    );

    return response()->json(['status' => 'off']);
}
public function chats(LearningSession $session): JsonResponse
{
    $messages = $session->chatSentimentLogs()
        ->with(['user.roles', 'replyTo.user'])
        ->orderBy('sent_at')
        ->orderBy('id')
        ->get()
        ->map(function ($chat) {
            $isStaff = ! $chat->user->hasRole('student');

            return [
                'id' => $chat->id,
                'user_id' => $chat->user_id,
                'user_name' => $chat->user->name,
                'is_staff' => $isStaff,
                'message' => $chat->message,
                'sentiment' => $chat->sentiment,
                'time' => Carbon::parse($chat->sent_at)->format('H:i'),
                'reply_to' => $chat->replyTo ? [
                    'id' => $chat->replyTo->id,
                    'user_name' => $chat->replyTo->user?->name ?? 'User',
                    'message' => Str::limit($chat->replyTo->message, 90),
                ] : null,
            ];
        })
        ->values();

    return response()->json([
        'count' => $messages->count(),
        'messages' => $messages,
    ]);
}
    public function storeChat(Request $request, LearningSession $session, ChatSentimentAnalyzer $analyzer)
    {
        abort_unless($session->status === 'active', 403, 'This session is not active.');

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

        [$sentiment, $confidence] = $analyzer->analyze($validated['message']);

        $log = $session->chatSentimentLogs()->create([
            'user_id' => $request->user()->id,
            'reply_to_id' => $parentChat?->id,
            'message' => $validated['message'],
            'sentiment' => $sentiment,
            'confidence' => $confidence,
            'sent_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $log->id,
                'user_name' => $request->user()->name,
                'message' => $log->message,
                'sentiment' => $log->sentiment,
                'confidence' => round($log->confidence * 100, 1),
                'time' => \Illuminate\Support\Carbon::parse($log->sent_at)->format('H:i'),
                'reply_to' => $parentChat ? [
                    'id' => $parentChat->id,
                    'user_name' => $parentChat->user?->name ?? 'User',
                    'message' => \Illuminate\Support\Str::limit($parentChat->message, 90),
                ] : null,
            ], 201);
        }

        return back()->with('success', 'Message sent.');
    }
    public function storeFace(Request $request, LearningSession $session): RedirectResponse|JsonResponse
    {
        abort_unless($session->status === 'active', 403, 'This learning session is not currently active.');

        $validated = $request->validate([
            'emotion' => ['required', 'string', 'in:happy,neutral,surprised,sad,angry,fear,disgust'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
        ]);

        $confidence = $validated['confidence'] ?? round(mt_rand(8200, 9600) / 10000, 4);

        $log = $session->facialExpressionLogs()->create([
            'user_id' => $request->user()->id,
            'emotion' => $validated['emotion'],
            'confidence' => $confidence,
            'recorded_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'emotion' => ucfirst($log->emotion),
                'confidence' => number_format($log->confidence * 100, 1) . '%',
                'time' => Carbon::parse($log->recorded_at)->format('H:i'),
            ], 201);
        }

        return redirect()
            ->route('classroom.sessions.show', $session)
            ->with('success', 'Facial expression snapshot logged: ' . ucfirst($validated['emotion']) . '.');
    }
    /**
     * Lightweight keyword-based sentiment classifier for live classroom testing.
     *
     * @return array{0: string, 1: float}
     */
}
