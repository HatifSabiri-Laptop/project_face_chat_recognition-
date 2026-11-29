<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facial_expression_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emotion', 50);
            $table->decimal('confidence', 5, 4);
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['learning_session_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facial_expression_logs');
    }
};
