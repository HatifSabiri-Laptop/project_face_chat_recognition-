<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BimodalTelemetryTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private LearningSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['admin', 'lecturer', 'student'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->lecturer = User::factory()->create(['name' => 'Dr. Andi']);
        $this->lecturer->assignRole('lecturer');

        $this->student = User::factory()->create(['name' => 'Student One']);
        $this->student->assignRole('student');

        $course = Course::create([
            'code' => 'IF-301',
            'title' => 'Bimodal Analytics',
            'lecturer_id' => $this->lecturer->id,
        ]);

        $this->session = LearningSession::create([
            'course_id' => $course->id,
            'title' => 'Week 3 Live Lab',
            'status' => 'active',
            'started_at' => now(),
        ]);
    }

    public function test_student_can_log_negated_chat_and_webcam_emotion_via_ajax(): void
    {
        $this->actingAs($this->student)
            ->postJson(route('classroom.sessions.chat', $this->session), [
                'message' => "I don't understand this algorithm",
            ])
            ->assertCreated()
            ->assertJsonPath('sentiment', 'negative');

        $this->actingAs($this->student)
            ->postJson(route('classroom.sessions.face', $this->session), [
                'emotion' => 'happy',
                'confidence' => 0.92,
            ])
            ->assertCreated()
            ->assertJsonPath('emotion', 'Happy');

        $this->assertDatabaseHas('chat_sentiment_logs', [
            'learning_session_id' => $this->session->id,
            'user_id' => $this->student->id,
            'sentiment' => 'negative',
        ]);

        $this->assertDatabaseHas('facial_expression_logs', [
            'learning_session_id' => $this->session->id,
            'user_id' => $this->student->id,
            'emotion' => 'happy',
        ]);
    }

    public function test_lecturer_replies_are_excluded_from_student_engagement_metrics(): void
    {
        // 1. Student logs 1 positive chat and 1 happy face
        $this->actingAs($this->student)
            ->postJson(route('classroom.sessions.chat', $this->session), [
                'message' => 'Very clear explanation!',
            ])
            ->assertCreated();

        $this->actingAs($this->student)
            ->postJson(route('classroom.sessions.face', $this->session), [
                'emotion' => 'happy',
                'confidence' => 0.95,
            ])
            ->assertCreated();

        // 2. Lecturer sends a reply containing negative-sounding words
        $this->actingAs($this->lecturer)
            ->postJson(route('live-monitor.chat', $this->session), [
                'message' => 'Do not worry if this problem feels hard, let us review.',
            ])
            ->assertCreated()
            ->assertJsonPath('log.is_staff', true);

        // 3. Stats must count ONLY the student's 1 chat and 1 face log
        $this->actingAs($this->lecturer)
            ->getJson(route('live-monitor.stats', $this->session))
            ->assertOk()
            ->assertJsonPath('total_chat_logs', 1)
            ->assertJsonPath('total_face_logs', 1)
            ->assertJsonPath('sentiments.positive', 1)
            ->assertJsonPath('sentiments.negative', 0)
            ->assertJsonPath('students_monitored', 1);
    }

    public function test_ingestion_api_requires_valid_api_key(): void
    {
        $endpoint = "/api/sessions/{$this->session->id}/face-logs";
        $payload = [
            'user_id' => $this->student->id,
            'emotion' => 'surprised',
            'confidence' => 0.88,
        ];

        $this->postJson($endpoint, $payload)->assertUnauthorized();

        $this->withHeader('X-API-KEY', 'wrong-key')
            ->postJson($endpoint, $payload)
            ->assertUnauthorized();

        $this->withHeader('X-API-KEY', env('INGESTION_API_KEY', 'test-ingestion-key'))
            ->postJson($endpoint, $payload)
            ->assertCreated();
    }
}