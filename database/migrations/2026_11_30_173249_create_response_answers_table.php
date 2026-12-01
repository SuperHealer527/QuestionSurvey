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
        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_response_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('numeric_value', 8, 2)->nullable();
            $table->string('axis_one_value')->nullable();
            $table->string('axis_two_value')->nullable();
            $table->boolean('skipped')->default(false);
            $table->dateTime('answered_at');
            $table->timestamps();
            $table->unique(['survey_response_id', 'question_id']);
            $table->index(['question_id', 'answered_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};
