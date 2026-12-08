<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('program_studi')) {
            Schema::create('program_studi', function (Blueprint $table): void {
                $table->id();
                $table->string('kode', 20)->unique();
                $table->string('nama', 150);
                $table->boolean('is_active')->default(true);
                $table->timestampsTz();
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'program_studi_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('program_studi_id')
                    ->nullable()
                    ->constrained('program_studi')
                    ->nullOnDelete();
                $table->index('program_studi_id', 'users_program_studi_id_index');
            });
        }

        // Keep the role set explicit while preserving the legacy `admin` role.
        // Existing admin users retain their access; new academic staff can use
        // the least-privilege `staf_akademik` role.
        if (Schema::hasTable('users') && DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role');
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('mahasiswa', 'dosen_pa', 'kaprodi', 'staf_akademik', 'admin'))");
        }
    }

    public function down(): void
    {
        // This migration introduces institutional ownership data and a new
        // least-privilege role. An automatic rollback would either delete
        // program mappings or silently promote staff to full admin. Keep it
        // forward-only; rollbacks require a separately reviewed data migration.
    }
};
