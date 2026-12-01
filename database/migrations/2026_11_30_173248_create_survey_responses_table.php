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
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_event_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_link_id')->constrained()->restrictOnDelete();
            $table->uuid('client_submission_id');
            $table->string('device_key', 64)->nullable();
            $table->string('dedupe_key', 64)->nullable()->unique();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->unique(['event_link_id', 'client_submission_id']);
            $table->index(['survey_event_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_responses');
    }
};
