<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecuta las migraciones.
     */
    public function up(): void
    {
        Schema::create('vocational_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->json('answers');
            $table->json('riasec_scores');
            $table->json('academic_scores')->nullable();
            $table->string('result_code', 3);
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Revierte las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('vocational_assessments');
    }
};
