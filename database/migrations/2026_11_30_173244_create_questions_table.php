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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('prompt');
            $table->string('type');
            $table->unsignedTinyInteger('scale_min')->nullable();
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->string('axis_one_name')->nullable();
            $table->json('axis_one_values')->nullable();
            $table->string('axis_two_name')->nullable();
            $table->json('axis_two_values')->nullable();
            $table->boolean('allow_skip')->default(false);
            $table->string('skip_label')->nullable();
            $table->string('thank_you_message')->default('ご回答ありがとうございました');
            $table->unsignedInteger('cooldown_seconds')->default(3);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
