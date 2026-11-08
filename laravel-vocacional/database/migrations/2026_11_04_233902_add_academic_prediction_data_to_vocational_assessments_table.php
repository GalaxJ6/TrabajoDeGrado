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
        Schema::table('vocational_assessments', function (Blueprint $table) {
            $table->json('academic_context')->nullable()->after('academic_scores');
            $table->json('academic_predictions')->nullable()->after('academic_context');
            $table->string('questionnaire_version')->nullable()->after('academic_predictions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vocational_assessments', function (Blueprint $table) {
            $table->dropColumn(['academic_context', 'academic_predictions', 'questionnaire_version']);
        });
    }
};
