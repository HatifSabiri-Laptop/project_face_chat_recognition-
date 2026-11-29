<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('learning_sessions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('course_id')->constrained()->cascadeOnDelete();
        $table->string('title', 150);
        $table->timestamp('started_at')->nullable();
        $table->timestamp('ended_at')->nullable();
        $table->string('status', 30)->default('scheduled'); // scheduled, active, completed
        $table->timestamps();

        $table->index(['course_id', 'status']);
    });
}
};
