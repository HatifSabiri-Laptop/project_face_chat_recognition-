<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacialExpressionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_session_id',
        'user_id',
        'emotion',
        'confidence',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'recorded_at' => 'datetime',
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