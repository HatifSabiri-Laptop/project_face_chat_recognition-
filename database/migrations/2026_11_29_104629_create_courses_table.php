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
    Schema::create('courses', function (Blueprint $table) {
        $table->id();
        $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();
        $table->string('code', 50)->unique();
        $table->string('title', 150);
        $table->text('description')->nullable();
        $table->timestamps();
    });
}
};
