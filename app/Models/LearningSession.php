<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSession extends Model
{
    use HasFactory;

    protected $fillable = ['course_id', 'title', 'started_at', 'ended_at', 'status'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function facialExpressionLogs(): HasMany
    {
        return $this->hasMany(FacialExpressionLog::class);
    }

    public function chatSentimentLogs(): HasMany
    {
        return $this->hasMany(ChatSentimentLog::class);
    }
}