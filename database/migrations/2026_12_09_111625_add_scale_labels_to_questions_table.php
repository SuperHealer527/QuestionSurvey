<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('scale_min_label')->nullable()->after('scale_max');
            $table->string('scale_max_label')->nullable()->after('scale_min_label');
        });

        DB::table('questions')
            ->where('type', 'scale')
            ->update([
                'scale_min_label' => 'まったく満足していない',
                'scale_max_label' => 'とても満足している',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['scale_min_label', 'scale_max_label']);
        });
    }
};
