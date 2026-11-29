<?php

namespace Database\Seeders;

use App\Models\ChatSentimentLog;
use App\Models\Course;
use App\Models\FacialExpressionLog;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BimodalAnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        $lecturer = User::firstOrCreate(
            ['email' => 'lecturer@example.com'],
            ['name' => 'Dr. Andi Wijaya', 'password' => Hash::make('password')]
        );
        $lecturer->syncRoles(['lecturer']);

        $student1 = User::firstOrCreate(
            ['email' => 'student@example.com'],
            ['name' => 'Student User', 'password' => Hash::make('password')]
        );
        $student1->syncRoles(['student']);

        $student2 = User::firstOrCreate(
            ['email' => 'student2@example.com'],
            ['name' => 'Budi Santoso', 'password' => Hash::make('password')]
        );
        $student2->syncRoles(['student']);

        $course = Course::firstOrCreate(
            ['code' => 'IF-301'],
            [
                'lecturer_id' => $lecturer->id,
                'title' => 'Web Programming & Analytics',
                'description' => 'Bimodal engagement tracking for synchronous online learning.',
            ]
        );

        $session = LearningSession::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Week 1: Laravel Architecture & MVC'],
            [
                'started_at' => now()->subHours(2),
                'ended_at' => now()->subHour(),
                'status' => 'completed',
            ]
        );

        if ($session->facialExpressionLogs()->count() === 0) {
            $faceLogs = [
                [$student1->id, 'happy', 0.9240, 110],
                [$student1->id, 'neutral', 0.8510, 95],
                [$student1->id, 'surprised', 0.7835, 80],
                [$student2->id, 'neutral', 0.8890, 105],
                [$student2->id, 'sad', 0.7420, 90],
                [$student2->id, 'happy', 0.9115, 70],
            ];

            foreach ($faceLogs as [$userId, $emotion, $confidence, $minsAgo]) {
                FacialExpressionLog::create([
                    'learning_session_id' => $session->id,
                    'user_id' => $userId,
                    'emotion' => $emotion,
                    'confidence' => $confidence,
                    'recorded_at' => now()->subMinutes($minsAgo),
                ]);
            }
        }

        if ($session->chatSentimentLogs()->count() === 0) {
            $chatLogs = [
                [$student1->id, 'The MVC diagram makes the request flow very clear!', 'positive', 0.9410, 108],
                [$student2->id, 'Wait, I am slightly confused about where middleware runs.', 'negative', 0.8125, 92],
                [$student1->id, 'Can you share the migration command again?', 'neutral', 0.8650, 84],
                [$student2->id, 'Got it now, thanks for explaining that!', 'positive', 0.9320, 68],
            ];

            foreach ($chatLogs as [$userId, $message, $sentiment, $confidence, $minsAgo]) {
                ChatSentimentLog::create([
                    'learning_session_id' => $session->id,
                    'user_id' => $userId,
                    'message' => $message,
                    'sentiment' => $sentiment,
                    'confidence' => $confidence,
                    'sent_at' => now()->subMinutes($minsAgo),
                ]);
            }
        }
    }
}