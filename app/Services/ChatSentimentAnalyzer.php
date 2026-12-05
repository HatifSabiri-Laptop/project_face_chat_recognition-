<?php

namespace App\Services;

class ChatSentimentAnalyzer
{
    private const NEGATIONS = [
        'not', 'no', 'never', 'hardly', 'barely', 'without',
        "don't", 'dont', "doesn't", 'doesnt', "didn't", 'didnt',
        "can't", 'cant', 'cannot', "won't", 'wont',
        "isn't", 'isnt', "aren't", 'arent', "wasn't", 'wasnt',
        'tidak', 'tak', 'bukan', 'belum', 'kurang', 'gak', 'ga', 'nggak', 'ngga', 'gk', 'tdk',
    ];

    private const NEGATIVE_PHRASES = [
        'too fast', 'too slow', 'too hard', 'too difficult', 'no idea', 'give up',
        'makes no sense', 'make no sense', "doesn't make sense", 'doesnt make sense',
        "can't follow", 'cant follow', 'cannot follow', 'hard to follow', 'lost track',
        'terlalu cepat', 'kurang jelas', 'tidak jelas', 'gak jelas', 'nggak jelas',
    ];

    private const POSITIVE_PHRASES = [
        'got it', 'make sense', 'makes sense', 'well explained', 'terima kasih',
    ];

    private const POSITIVE_WORDS = [
        'clear', 'great', 'thanks', 'thank', 'good', 'helpful', 'understand', 'understood',
        'interesting', 'fun', 'nice', 'smooth', 'awesome', 'love', 'happy', 'excited',
        'easy', 'simple', 'perfect', 'cool', 'amazing', 'brilliant', 'enjoy', 'enjoying',
        'agree', 'paham', 'mengerti', 'ngerti', 'jelas', 'bagus', 'baik', 'seru',
        'menarik', 'mudah', 'gampang', 'mantap', 'keren', 'suka', 'senang', 'makasih', 'membantu',
    ];

    private const NEGATIVE_WORDS = [
        'angry', 'mad', 'annoyed', 'frustrated', 'bored', 'boring', 'tired', 'sleepy',
        'sad', 'upset', 'stressed', 'anxious', 'worried', 'confused', 'confusing',
        'lost', 'stuck', 'error', 'bug', 'broken', 'fail', 'failed', 'hard', 'difficult',
        'problem', 'issue', 'unclear', 'slow', 'bad', 'worst', 'hate', 'terrible',
        'horrible', 'dizzy', 'headache', 'overwhelmed', 'lag', 'lagging',
        'bingung', 'susah', 'sulit', 'gagal', 'bosan', 'bosen', 'marah', 'kesal', 'kesel',
        'sedih', 'capek', 'lelah', 'ngantuk', 'pusing', 'ribet', 'rumit', 'jelek',
        'buruk', 'parah', 'lambat', 'lemot',
    ];

    /**
     * Analyze chat sentiment with English/Indonesian negation handling.
     *
     * @return array{0: string, 1: float}
     */
    public function analyze(string $message): array
    {
        $text = str_replace(["’", "‘", "`"], "'", mb_strtolower($message));

        $posScore = 0.0;
        $negScore = 0.0;

        // 1. Check multi-word negative idioms first and strip them to avoid false positive matches
        foreach (self::NEGATIVE_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $negScore += 1.5;
                $text = str_replace($phrase, ' ', $text);
            }
        }

        // 2. Check multi-word positive idioms
        foreach (self::POSITIVE_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $posScore += 1.3;
                $text = str_replace($phrase, ' ', $text);
            }
        }

        // 3. Token-level scoring with a 3-word negation lookback window
        $clean = preg_replace("/[^a-z'\s]/u", ' ', $text) ?? '';
        $tokens = array_values(array_filter(explode(' ', $clean), fn ($t) => $t !== ''));

        $negationLookup = array_flip(self::NEGATIONS);
        $posLookup = array_flip(self::POSITIVE_WORDS);
        $negLookup = array_flip(self::NEGATIVE_WORDS);

        foreach ($tokens as $index => $token) {
            $isNegated = false;
            $windowStart = max(0, $index - 3);
            for ($i = $windowStart; $i < $index; $i++) {
                if (isset($negationLookup[$tokens[$i]])) {
                    $isNegated = true;
                    break;
                }
            }

            if (isset($posLookup[$token])) {
                if ($isNegated) {
                    // e.g. "don't understand", "not clear", "belum paham"
                    $negScore += 1.4;
                } else {
                    $posScore += 1.0;
                }
            } elseif (isset($negLookup[$token])) {
                if ($isNegated) {
                    // e.g. "not confused", "tidak susah"
                    $posScore += 1.0;
                } else {
                    // Slight priority on disengagement signals for classroom alerts
                    $negScore += 1.1;
                }
            }
        }

        if ($negScore > $posScore) {
            return ['negative', round(min(0.97, 0.78 + ($negScore * 0.08)), 4)];
        }

        if ($posScore > $negScore) {
            return ['positive', round(min(0.97, 0.78 + ($posScore * 0.08)), 4)];
        }

        return ['neutral', 0.8500];
    }
}