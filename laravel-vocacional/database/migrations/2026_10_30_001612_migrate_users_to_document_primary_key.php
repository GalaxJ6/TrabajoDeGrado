<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    /**
     * Rebuilds empty legacy tables using the document number as the user key.
     */
    public function up(): void
    {
        if (
            Schema::hasColumn('users', 'document_type')
            && Schema::getColumnType('users', 'id') === 'varchar'
            && Schema::getColumnType('vocational_assessments', 'user_id') === 'varchar'
            && Schema::getColumnType('sessions', 'user_id') === 'varchar'
        ) {
            return;
        }

        if (DB::table('users')->exists() || DB::table('vocational_assessments')->exists()) {
            throw new RuntimeException(
                'No se puede cambiar la clave primaria porque hay usuarios o evaluaciones guardados. '
                .'Asigna documentos a las cuentas y migra sus relaciones antes de continuar, '
                .'o reinicia la base únicamente si autorizas perder esos datos.'
            );
        }

        Schema::dropIfExists('vocational_assessments');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('document_type', 24);
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->string('gender', 24)->default('prefiero_no_decir')->index();
            $table->boolean('is_admin')->default(false)->index();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id', 30)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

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
            $table->string('career_interest', 64)->nullable()->index();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Restores the previous schema only when no user data depends on this key.
     */
    public function down(): void
    {
        if (DB::table('users')->exists() || DB::table('vocational_assessments')->exists()) {
            throw new RuntimeException(
                'No se puede revertir el identificador de documento mientras existan usuarios o evaluaciones.'
            );
        }

        Schema::dropIfExists('vocational_assessments');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->string('gender', 24)->default('prefiero_no_decir')->index();
            $table->boolean('is_admin')->default(false)->index();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('vocational_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('answers');
            $table->json('riasec_scores');
            $table->json('academic_scores')->nullable();
            $table->string('result_code', 3);
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->string('career_interest', 64)->nullable()->index();

            $table->index(['user_id', 'created_at']);
        });
    }
};
