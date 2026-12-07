<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sentiment_logs', function (Blueprint $table) {
            $table->foreignId('reply_to_id')
                ->nullable()
                ->after('user_id')
                ->constrained('chat_sentiment_logs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chat_sentiment_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
        });
    }
};