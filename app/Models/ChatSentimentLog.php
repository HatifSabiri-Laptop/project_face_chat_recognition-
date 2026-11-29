<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatSentimentLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_session_id',
        'user_id',
        'message',
        'sentiment',
        'confidence',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'sent_at' => 'datetime',
        ];
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}