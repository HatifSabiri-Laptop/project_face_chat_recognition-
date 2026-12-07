<?php

namespace Tests\Unit;

use App\Services\ChatSentimentAnalyzer;
use PHPUnit\Framework\TestCase;

class ChatSentimentAnalyzerTest extends TestCase
{
    private ChatSentimentAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyzer = new ChatSentimentAnalyzer();
    }

    public function test_classifies_english_and_indonesian_positive_messages(): void
    {
        [$enSentiment, $enConf] = $this->analyzer->analyze('The explanation is very clear and helpful, thanks!');
        [$idSentiment, $idConf] = $this->analyzer->analyze('Penjelasannya sangat jelas dan mudah dipahami');

        $this->assertSame('positive', $enSentiment);
        $this->assertGreaterThan(0.75, $enConf);
        $this->assertSame('positive', $idSentiment);
        $this->assertGreaterThan(0.75, $idConf);
    }

    public function test_classifies_negated_positive_phrases_as_negative(): void
    {
        $samples = [
            "I don't understand what the professor is saying",
            'i dont understand the lessons',
            'saya gak bisa paham bahasanya',
            'kurang jelas penjelasannya',
        ];

        foreach ($samples as $message) {
            [$sentiment] = $this->analyzer->analyze($message);
            $this->assertSame('negative', $sentiment, "Failed asserting negative sentiment for: {$message}");
        }
    }

    public function test_classifies_direct_disengagement_words_as_negative(): void
    {
        $samples = [
            'i am a bit angry',
            'i feel bored now',
            'pelajaran hari ini sangat susah dan bikin bingung',
        ];

        foreach ($samples as $message) {
            [$sentiment] = $this->analyzer->analyze($message);
            $this->assertSame('negative', $sentiment, "Failed asserting negative sentiment for: {$message}");
        }
    }

    public function test_classifies_negated_negative_phrases_as_positive(): void
    {
        [$sentiment] = $this->analyzer->analyze('I am not confused anymore');

        $this->assertSame('positive', $sentiment);
    }

    public function test_classifies_factual_statements_as_neutral(): void
    {
        [$sentiment, $confidence] = $this->analyzer->analyze('The session starts at 09:00 tomorrow');

        $this->assertSame('neutral', $sentiment);
        $this->assertSame(0.85, $confidence);
    }
}