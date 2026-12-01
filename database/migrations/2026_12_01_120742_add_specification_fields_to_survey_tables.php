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
        Schema::table('organizations', function (Blueprint $table) {
            $table->unsignedSmallInteger('reference_threshold')->default(5);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('canonical_question_id')->nullable()->after('organization_id')->constrained('questions')->nullOnDelete();
            $table->index(['organization_id', 'canonical_question_id']);
        });

        Schema::table('survey_responses', function (Blueprint $table) {
            $table->boolean('suspected_rapid')->default(false)->after('completed_at');
            $table->index(['survey_event_id', 'suspected_rapid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('survey_responses', function (Blueprint $table) {
            $table->dropIndex(['survey_event_id', 'suspected_rapid']);
            $table->dropColumn('suspected_rapid');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'canonical_question_id']);
            $table->dropConstrainedForeignId('canonical_question_id');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('reference_threshold');
        });
    }
};
