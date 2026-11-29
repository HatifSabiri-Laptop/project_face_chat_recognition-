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

        $sessionsData = [
            [
                'title' => 'Week 1: Laravel Architecture & MVC',
                'started_at' => now()->subDays(14)->setTime(9, 0),
                'ended_at' => now()->subDays(14)->setTime(10, 40),
                'status' => 'completed',
                'face_logs' => [
                    [$student1->id, 'happy', 0.9240, 10],
                    [$student1->id, 'neutral', 0.8510, 35],
                    [$student2->id, 'sad', 0.7420, 50],
                    [$student2->id, 'happy', 0.9115, 80],
                ],
                'chat_logs' => [
                    [$student1->id, 'The MVC diagram makes the request flow very clear!', 'positive', 0.9410, 15],
                    [$student2->id, 'Wait, I am slightly confused about where middleware runs.', 'negative', 0.8125, 48],
                    [$student2->id, 'Got it now, thanks for explaining that!', 'positive', 0.9320, 75],
                ],
            ],
            [
                'title' => 'Week 2: Eloquent ORM & Relationships',
                'started_at' => now()->subDays(7)->setTime(9, 0),
                'ended_at' => now()->subDays(7)->setTime(10, 40),
                'status' => 'completed',
                'face_logs' => [
                    [$student1->id, 'neutral', 0.8830, 12],
                    [$student1->id, 'surprised', 0.8145, 40],
                    [$student2->id, 'happy', 0.9020, 60],
                    [$student1->id, 'happy', 0.9380, 85],
                ],
                'chat_logs' => [
                    [$student1->id, 'Does eager loading with() prevent the N+1 query problem?', 'neutral', 0.8740, 22],
                    [$student2->id, 'That foreignId constrained syntax is much cleaner than raw SQL.', 'positive', 0.9180, 55],
                ],
            ],
            [
                'title' => 'Week 3: Bimodal Emotion & Sentiment Pipelines',
                'started_at' => now()->subMinutes(45),
                'ended_at' => now()->addMinutes(55),
                'status' => 'active',
                'face_logs' => [
                    [$student1->id, 'happy', 0.8960, 10],
                    [$student2->id, 'neutral', 0.8420, 20],
                    [$student2->id, 'surprised', 0.7950, 30],
                    [$student1->id, 'neutral', 0.8710, 38],
                ],
                'chat_logs' => [
                    [$student1->id, 'How frequently should the webcam send facial predictions to Laravel?', 'neutral', 0.8590, 14],
                    [$student2->id, 'My local test with sample JSON logs is working smoothly!', 'positive', 0.9510, 28],
                    [$student2->id, 'The confidence threshold drops when lighting is dim.', 'negative', 0.7840, 36],
                ],
            ],
            [
                'title' => 'Week 4: Real-Time Analytics Dashboard & Evaluation',
                'started_at' => now()->addDays(7)->setTime(9, 0),
                'ended_at' => now()->addDays(7)->setTime(10, 40),
                'status' => 'scheduled',
                'face_logs' => [],
                'chat_logs' => [],
            ],
        ];

        foreach ($sessionsData as $data) {
            $session = LearningSession::firstOrCreate(
                ['course_id' => $course->id, 'title' => $data['title']],
                [
                    'started_at' => $data['started_at'],
                    'ended_at' => $data['ended_at'],
                    'status' => $data['status'],
                ]
            );

            if ($session->facialExpressionLogs()->count() === 0) {
                foreach ($data['face_logs'] as [$userId, $emotion, $confidence, $offsetMins]) {
                    FacialExpressionLog::create([
                        'learning_session_id' => $session->id,
                        'user_id' => $userId,
                        'emotion' => $emotion,
                        'confidence' => $confidence,
                        'recorded_at' => $session->started_at->copy()->addMinutes($offsetMins),
                    ]);
                }
            }

            if ($session->chatSentimentLogs()->count() === 0) {
                foreach ($data['chat_logs'] as [$userId, $message, $sentiment, $confidence, $offsetMins]) {
                    ChatSentimentLog::create([
                        'learning_session_id' => $session->id,
                        'user_id' => $userId,
                        'message' => $message,
                        'sentiment' => $sentiment,
                        'confidence' => $confidence,
                        'sent_at' => $session->started_at->copy()->addMinutes($offsetMins),
                    ]);
                }
            }
        }
    }
}