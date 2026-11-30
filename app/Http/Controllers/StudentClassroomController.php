<?php

namespace App\Http\Controllers;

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

    public function storeChat(Request $request, LearningSession $session): RedirectResponse
    {
        abort_unless($session->status === 'active', 403, 'This learning session is not currently active.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        [$sentiment, $confidence] = $this->analyzeSentiment($validated['message']);

        $session->chatSentimentLogs()->create([
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
            'sentiment' => $sentiment,
            'confidence' => $confidence,
            'sent_at' => now(),
        ]);

        return redirect()
            ->route('classroom.sessions.show', $session)
            ->with('success', "Message sent (detected sentiment: {$sentiment}).");
    }

    public function storeFace(Request $request, LearningSession $session): RedirectResponse
    {
        abort_unless($session->status === 'active', 403, 'This learning session is not currently active.');

        $validated = $request->validate([
            'emotion' => ['required', 'string', 'in:happy,neutral,surprised,sad,angry,fear,disgust'],
            'confidence' => ['nullable', 'numeric', 'between:0.5,1'],
        ]);

        $confidence = $validated['confidence'] ?? round(mt_rand(8200, 9600) / 10000, 4);

        $session->facialExpressionLogs()->create([
            'user_id' => $request->user()->id,
            'emotion' => $validated['emotion'],
            'confidence' => $confidence,
            'recorded_at' => now(),
        ]);

        return redirect()
            ->route('classroom.sessions.show', $session)
            ->with('success', 'Facial expression snapshot logged: ' . ucfirst($validated['emotion']) . '.');
    }

    /**
     * Lightweight keyword-based sentiment classifier for live classroom testing.
     *
     * @return array{0: string, 1: float}
     */
    private function analyzeSentiment(string $message): array
    {
        $text = mb_strtolower($message);

        $positiveWords = ['clear', 'great', 'thanks', 'thank', 'good', 'helpful', 'understand', 'understood', 'got it', 'nice', 'smooth', 'awesome', 'love', 'paham', 'jelas', 'bagus', 'terima kasih'];
        $negativeWords = ['confused', 'confusing', 'error', 'stuck', 'hard', 'difficult', 'problem', 'issue', 'unclear', 'lost', 'fail', 'broken', 'slow', 'bingung', 'susah', 'sulit', 'gagal'];

        $posHits = 0;
        foreach ($positiveWords as $word) {
            if (str_contains($text, $word)) {
                $posHits++;
            }
        }

        $negHits = 0;
        foreach ($negativeWords as $word) {
            if (str_contains($text, $word)) {
                $negHits++;
            }
        }

        if ($posHits > $negHits) {
            return ['positive', round(min(0.97, 0.82 + ($posHits * 0.05)), 4)];
        }

        if ($negHits > $posHits) {
            return ['negative', round(min(0.96, 0.80 + ($negHits * 0.05)), 4)];
        }

        return ['neutral', 0.8500];
    }
}