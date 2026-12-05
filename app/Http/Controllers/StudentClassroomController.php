<?php

namespace App\Http\Controllers;
use Illuminate\Http\JsonResponse;
use App\Services\ChatSentimentAnalyzer;
use Illuminate\Support\Carbon;
use App\Models\LearningSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
            'chatSentimentLogs' => fn ($q) => $q->with('user')->orderBy('sent_at'),
        ]);

        $myFaceLogs = $session->facialExpressionLogs()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('recorded_at')
            ->take(8)
            ->get();

        return view('classroom.show', compact('session', 'myFaceLogs'));
    }

   public function storeChat(Request $request, LearningSession $session): RedirectResponse|JsonResponse
    {
        abort_unless($session->status === 'active', 403, 'This learning session is not currently active.');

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

        if ($request->expectsJson()) {
            return response()->json([
                'user_name' => $request->user()->name,
                'message' => $log->message,
                'sentiment' => $log->sentiment,
                'time' => Carbon::parse($log->sent_at)->format('H:i'),
            ], 201);
        }

        return redirect()
            ->route('classroom.sessions.show', $session)
            ->with('success', "Message sent (detected sentiment: {$sentiment}).");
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