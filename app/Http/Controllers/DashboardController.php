<?php

namespace App\Http\Controllers;

use App\Models\ChatSentimentLog;
use App\Models\Course;
use App\Models\FacialExpressionLog;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            $activeSessions = LearningSession::with(['course.lecturer'])
                ->where('status', 'active')
                ->orderByDesc('started_at')
                ->take(6)
                ->get();

            $recentNegativeChats = ChatSentimentLog::with(['user', 'learningSession'])
                ->where('sentiment', 'negative')
                ->orderByDesc('sent_at')
                ->take(5)
                ->get();

            return view('dashboard', [
                'role' => 'admin',
                'stats' => [
                    'users' => User::count(),
                    'courses' => Course::count(),
                    'active_sessions' => LearningSession::where('status', 'active')->count(),
                    'total_logs' => FacialExpressionLog::count() + ChatSentimentLog::count(),
                    'face_logs' => FacialExpressionLog::count(),
                    'chat_logs' => ChatSentimentLog::count(),
                ],
                'activeSessions' => $activeSessions,
                'recentNegativeChats' => $recentNegativeChats,
            ]);
        }

        if ($user->hasRole('lecturer')) {
            $courses = Course::withCount('learningSessions')
                ->where('lecturer_id', $user->id)
                ->orderBy('code')
                ->get();

            $courseIds = $courses->pluck('id');
            $sessionIds = LearningSession::whereIn('course_id', $courseIds)->pluck('id');

            $activeSessions = LearningSession::with('course')
                ->whereIn('course_id', $courseIds)
                ->whereIn('status', ['active', 'scheduled'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderBy('started_at')
                ->take(6)
                ->get();

            $recentNegativeChats = ChatSentimentLog::with(['user', 'learningSession'])
                ->whereIn('learning_session_id', $sessionIds)
                ->where('sentiment', 'negative')
                ->orderByDesc('sent_at')
                ->take(5)
                ->get();

            return view('dashboard', [
                'role' => 'lecturer',
                'stats' => [
                    'courses' => $courses->count(),
                    'active_sessions' => LearningSession::whereIn('course_id', $courseIds)
                        ->where('status', 'active')
                        ->count(),
                    'face_logs' => FacialExpressionLog::whereIn('learning_session_id', $sessionIds)->count(),
                    'chat_logs' => ChatSentimentLog::whereIn('learning_session_id', $sessionIds)->count(),
                ],
                'courses' => $courses,
                'activeSessions' => $activeSessions,
                'recentNegativeChats' => $recentNegativeChats,
            ]);
        }

        // Student role
        $activeSessions = LearningSession::with(['course.lecturer'])
            ->whereIn('status', ['active', 'scheduled'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('started_at')
            ->get();

        $myFaceCount = FacialExpressionLog::where('user_id', $user->id)->count();
        $myChatCount = ChatSentimentLog::where('user_id', $user->id)->count();

        $latestFace = FacialExpressionLog::where('user_id', $user->id)
            ->orderByDesc('recorded_at')
            ->first();

        $myRecentChats = ChatSentimentLog::with('learningSession')
            ->where('user_id', $user->id)
            ->orderByDesc('sent_at')
            ->take(5)
            ->get();

        return view('dashboard', [
            'role' => 'student',
            'stats' => [
                'active_sessions' => $activeSessions->where('status', 'active')->count(),
                'my_face_logs' => $myFaceCount,
                'my_chat_logs' => $myChatCount,
                'latest_emotion' => $latestFace ? ucfirst($latestFace->emotion) : 'None yet',
            ],
            'activeSessions' => $activeSessions,
            'myRecentChats' => $myRecentChats,
        ]);
    }
}