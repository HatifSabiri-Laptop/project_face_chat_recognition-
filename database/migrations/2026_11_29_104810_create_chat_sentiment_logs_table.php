<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sentiment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('sentiment', 30);
            $table->decimal('confidence', 5, 4);
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();

            $table->index(['learning_session_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sentiment_logs');
    }
};