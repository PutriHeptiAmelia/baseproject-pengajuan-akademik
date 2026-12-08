<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan pilihan layanan akademik umum untuk instalasi yang sudah berjalan.
     * insertOrIgnore menjaga data/kode layanan yang sudah ada dan tidak mengubah
     * layanan yang sengaja dinonaktifkan oleh administrator.
     */
    public function up(): void
    {
        if (! Schema::hasTable('jenis_layanan')) {
            throw new RuntimeException('Tabel jenis_layanan belum tersedia. Jalankan migration dasar terlebih dahulu.');
        }

        $now = now();

        $services = [
            ['kode' => 'SKAK', 'nama' => 'Surat Keterangan Aktif Kuliah', 'deskripsi' => 'Surat keterangan bahwa mahasiswa masih aktif berkuliah pada semester berjalan.'],
            ['kode' => 'SKL', 'nama' => 'Surat Keterangan Lulus', 'deskripsi' => 'Surat keterangan kelulusan sementara sebelum ijazah resmi diterbitkan.'],
            ['kode' => 'CUTI', 'nama' => 'Pengajuan Cuti Akademik', 'deskripsi' => 'Permohonan izin berhenti studi sementara pada semester berjalan.'],
            ['kode' => 'AKTIFKEMBALI', 'nama' => 'Permohonan Aktif Kembali Setelah Cuti', 'deskripsi' => 'Permohonan untuk melanjutkan status aktif kuliah setelah masa cuti akademik berakhir.'],
            ['kode' => 'PERPANJANGAN', 'nama' => 'Permohonan Perpanjangan Masa Studi', 'deskripsi' => 'Permohonan perpanjangan masa studi sesuai ketentuan akademik program studi.'],
            ['kode' => 'PERUBAHANKRS', 'nama' => 'Permohonan Perubahan KRS', 'deskripsi' => 'Permohonan perubahan atau koreksi Kartu Rencana Studi pada periode yang diizinkan.'],
            ['kode' => 'KONVERSI', 'nama' => 'Permohonan Konversi Mata Kuliah', 'deskripsi' => 'Permohonan pengakuan atau konversi mata kuliah dari kegiatan/program lain sesuai kebijakan kampus.'],
            ['kode' => 'PINDAHPRODI', 'nama' => 'Permohonan Pindah Program Studi', 'deskripsi' => 'Permohonan perpindahan program studi di lingkungan perguruan tinggi.'],
            ['kode' => 'PINDAHKAMPUS', 'nama' => 'Permohonan Pindah Perguruan Tinggi', 'deskripsi' => 'Permohonan administrasi perpindahan mahasiswa ke perguruan tinggi lain.'],
            ['kode' => 'UNDURDIRI', 'nama' => 'Pengunduran Diri Mahasiswa', 'deskripsi' => 'Permohonan pengunduran diri resmi dari status mahasiswa.'],
            ['kode' => 'TRANSKRIP', 'nama' => 'Permohonan Transkrip Nilai', 'deskripsi' => 'Permohonan salinan transkrip nilai akademik sesuai format yang tersedia.'],
            ['kode' => 'LEGALISIR', 'nama' => 'Legalisasi Dokumen Akademik', 'deskripsi' => 'Permohonan legalisasi dokumen akademik yang diterbitkan perguruan tinggi.'],
            ['kode' => 'PENELITIAN', 'nama' => 'Surat Pengantar Penelitian', 'deskripsi' => 'Permohonan surat pengantar untuk pelaksanaan penelitian tugas akhir atau kegiatan akademik.'],
            ['kode' => 'OBSERVASI', 'nama' => 'Surat Izin Observasi Akademik', 'deskripsi' => 'Permohonan surat pengantar atau izin observasi untuk kegiatan akademik.'],
            ['kode' => 'MAGANG', 'nama' => 'Surat Pengantar Magang / PKL', 'deskripsi' => 'Permohonan surat pengantar untuk kegiatan magang atau praktik kerja lapangan.'],
            ['kode' => 'BEASISWA', 'nama' => 'Surat Rekomendasi Beasiswa', 'deskripsi' => 'Permohonan surat rekomendasi atau keterangan pendukung pengajuan beasiswa.'],
            ['kode' => 'NOBEASISWA', 'nama' => 'Surat Keterangan Tidak Sedang Menerima Beasiswa', 'deskripsi' => 'Permohonan keterangan status penerimaan beasiswa apabila dipersyaratkan oleh instansi tujuan.'],
            ['kode' => 'PEMBETULANDATA', 'nama' => 'Permohonan Pembetulan Data Akademik', 'deskripsi' => 'Permohonan koreksi data akademik yang tercatat pada sistem, disertai bukti pendukung.'],
            ['kode' => 'PENGANTAR', 'nama' => 'Surat Pengantar Administrasi Akademik', 'deskripsi' => 'Permohonan surat pengantar untuk keperluan administrasi akademik lain yang belum tercakup dalam kategori khusus.'],
        ];

        $rows = array_map(static fn (array $service): array => [
            ...$service,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $services);

        DB::table('jenis_layanan')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        // Data katalog sengaja tidak dihapus saat rollback karena mungkin sudah
        // dipakai oleh pengajuan mahasiswa dan direferensikan foreign key.
    }
};
