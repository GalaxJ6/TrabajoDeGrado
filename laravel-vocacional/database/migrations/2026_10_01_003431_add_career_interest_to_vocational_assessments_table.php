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
        Schema::table('vocational_assessments', function (Blueprint $table) {
            $table->string('career_interest', 64)->nullable()->index();
        });
    }

    /**
     * Revierte las migraciones.
     */
    public function down(): void
    {
        Schema::table('vocational_assessments', function (Blueprint $table) {
            $table->dropIndex(['career_interest']);
            $table->dropColumn('career_interest');
        });
    }
};
