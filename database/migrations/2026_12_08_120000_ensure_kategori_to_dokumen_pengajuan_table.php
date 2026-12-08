<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair/compatibility migration for existing installations.
     * Safe to run whether the kategori column is missing or already present.
     */
    public function up(): void
    {
        if (! Schema::hasTable('dokumen_pengajuan') || Schema::hasColumn('dokumen_pengajuan', 'kategori')) {
            return;
        }

        Schema::table('dokumen_pengajuan', function (Blueprint $table) {
            $table->string('kategori', 20)->default('lampiran');
        });
    }

    public function down(): void
    {
        // Forward-only compatibility repair. Do not drop a column that may
        // already contain document classification data.
    }
};
