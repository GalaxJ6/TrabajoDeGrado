<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class DocumentIdentityMigrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_empty_legacy_tables_are_rebuilt_with_document_keys(): void
    {
        $this->createLegacySchema();

        $this->documentIdentityMigration()->up();

        $this->assertSame('varchar', Schema::getColumnType('users', 'id'));
        $this->assertSame('varchar', Schema::getColumnType('vocational_assessments', 'user_id'));
        $this->assertSame('varchar', Schema::getColumnType('sessions', 'user_id'));
        $this->assertTrue(Schema::hasColumn('users', 'document_type'));
    }

    public function test_legacy_user_data_is_preserved_when_migration_refuses_to_run(): void
    {
        $this->createLegacySchema();

        DB::table('users')->insert([
            'name' => 'Cuenta existente',
            'email' => 'existente@example.test',
            'password' => 'hashed-password',
        ]);

        try {
            $this->documentIdentityMigration()->up();
            $this->fail('La migración debió detenerse porque la base tiene cuentas existentes.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('hay usuarios o evaluaciones guardados', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', [
            'email' => 'existente@example.test',
            'name' => 'Cuenta existente',
        ]);
    }

    private function createLegacySchema(): void
    {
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

    private function documentIdentityMigration(): Migration
    {
        return require database_path('migrations/2026_10_30_001612_migrate_users_to_document_primary_key.php');
    }
}
