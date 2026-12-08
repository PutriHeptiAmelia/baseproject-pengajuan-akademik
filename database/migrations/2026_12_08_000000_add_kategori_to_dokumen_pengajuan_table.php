
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan tabel tersedia.
        if (!Schema::hasTable('dokumen_pengajuan')) {
            throw new RuntimeException(
                'Tabel dokumen_pengajuan tidak ditemukan.'
            );
        }

        // Jangan menambahkan kolom jika sudah tersedia.
        if (!Schema::hasColumn('dokumen_pengajuan', 'kategori')) {
            Schema::table('dokumen_pengajuan', function (Blueprint $table) {
                $table->string('kategori', 20)
                    ->default('lampiran');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom untuk melindungi
        // data yang mungkin sudah tersimpan sebelumnya.
    }
};
