# Sistem Pengajuan Akademik

Portal pengajuan layanan administrasi akademik mahasiswa dengan verifikasi Dosen PA, persetujuan Kaprodi, pemrosesan staf akademik, dan penerbitan dokumen hasil.

## Teknologi

- Laravel 13, PHP 8.3+
- PostgreSQL
- React 19, Inertia 3, TypeScript
- Tailwind CSS 4, Vite+ 0.3

## Fitur utama

- Mahasiswa membuat pengajuan, melampirkan dokumen privat, melihat progres, dan mengirim ulang pengajuan yang diminta revisi.
- Dosen PA hanya melihat pengajuan mahasiswa bimbingannya dan memverifikasi tahap awal.
- Kaprodi hanya melihat pengajuan mahasiswa pada program studi yang ditugaskan dan menyetujui tahap berikutnya.
- Staf akademik memproses pengajuan yang telah disetujui Kaprodi dan menerbitkan dokumen hasil PDF.
- Riwayat status, keputusan, catatan, dan waktu tindakan disimpan untuk audit.
- Dokumen hanya diunduh melalui endpoint yang melakukan otorisasi, bukan URL publik.
- Formulir layanan menampilkan katalog, pencarian, validasi file, dan pesan kesalahan.

## Alur status

| Kode status | Makna |
|---|---|
| `diajukan` | Menunggu verifikasi Dosen PA |
| `diverifikasi_pa` | Dosen PA menyetujui; menunggu Kaprodi |
| `disetujui_kaprodi` | Kaprodi menyetujui; menunggu staf akademik |
| `diproses_staff` | Sedang diproses staf akademik |
| `selesai` | Dokumen hasil diterbitkan |
| `revisi` | Dikembalikan kepada mahasiswa untuk perbaikan |
| `ditolak` | Pengajuan ditolak |

Keputusan diselesaikan dengan target status eksplisit berdasarkan role dan keputusan. Sistem tidak memilih status berdasarkan angka ID atau `urutan` database.

## Instalasi pengembangan

Persyaratan minimum:

- PHP 8.3+ dengan ekstensi `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `pdo_pgsql`, `tokenizer`, dan `xml`.
- PostgreSQL.
- Composer 2.
- Node.js 22.18+ dan npm 10.9+ (Vite+ di lockfile mensyaratkan Node `^20.19.0 || ^22.18.0 || >=24.11.0`).

Langkah:

1. Salin `.env.example` menjadi `.env` dan isi konfigurasi PostgreSQL lokal.
2. Pasang dependensi:

   ```bash
   composer install
   npm ci
   ```

3. Siapkan aplikasi:

   ```bash
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   ```

   `db:seed` hanya untuk pengembangan lokal. Akun demo menggunakan password `password`; ganti sebelum digunakan oleh siapa pun dan jangan pernah menjalankan `UserSeeder` di production.

4. Jalankan Vite dan Laravel pada dua terminal:

   ```bash
   npm run dev
   ```

   ```bash
   php artisan serve
   ```

## Upgrade database yang sudah berisi data

1. Ambil backup PostgreSQL dan backup direktori `storage/app/private`.
2. Terapkan source code tanpa mengganti `.env`, `vendor`, `node_modules`, atau data `storage` milik instalasi yang sudah berjalan.
3. Jalankan seluruh migration yang belum tercatat:

   ```bash
   php artisan migrate
   php artisan optimize:clear
   php artisan migrate:status
   ```

4. **Jangan** menjalankan `migrate:fresh`, `migrate:refresh`, atau menghapus database.

Migration kolom `kategori` dibuat idempotent: kolom hanya ditambahkan jika belum tersedia. Migration workflow menormalkan kode status secara semantik, menjaga referensi lama, dan memperbaiki kasus tertentu ketika keputusan terakhir yang tersimpan adalah `setuju` tetapi status pengajuan terlanjur menjadi `ditolak` akibat bug pemetaan `urutan`.

## Role dan pembatasan akses

| Role | Hak akses utama |
|---|---|
| `mahasiswa` | Membuat, melihat pengajuan sendiri, unduh dokumen sendiri, kirim ulang setelah revisi |
| `dosen_pa` | Melihat pengajuan mahasiswa yang ditugaskan melalui `dosen_pa_id` dan berada pada program studi yang sama; memverifikasi tahap `diajukan` |
| `kaprodi` | Melihat dan memutuskan pengajuan mahasiswa yang `program_studi_id`-nya sama dengan akun Kaprodi; tahap keputusan `diverifikasi_pa` |
| `staf_akademik` | Melihat antrean lintas prodi; memproses dan menyelesaikan tahap yang telah disetujui Kaprodi |
| `admin` | Akses operasional lintas pengajuan; gunakan hanya untuk administrator sistem yang memang berwenang |

Pembatasan Dosen PA dan Kaprodi bersifat *fail-closed*: akun tanpa pemetaan program studi atau mahasiswa yang belum dipetakan tidak akan memperoleh akses antrean lintas prodi. Pembatasan Kaprodi bersifat *fail-closed*: akun Kaprodi yang belum memiliki `program_studi_id`, atau mahasiswa tanpa pemetaan program studi, tidak akan memperoleh akses lintas prodi. Halaman menampilkan peringatan jika akun Kaprodi belum dipetakan.

## Katalog layanan

Migration katalog menyiapkan 19 layanan awal (3 layanan dasar dan 16 tambahan). Daftar ini merupakan katalog awal yang harus diverifikasi oleh pemilik proses akademik. Persyaratan dokumen saat ini masih generik: 1–5 file PDF/JPG/JPEG/PNG, maksimal 5 MB per file. Persyaratan berbeda per layanan belum dikonfigurasi.

## Dokumentasi

- [Laporan audit final](AUDIT_DAN_PERUBAHAN.md)
- [Panduan deployment](DEPLOYMENT.md)
- [Checklist UAT dan pengujian](CHECKLIST_PENGUJIAN_LANJUTAN.md)

## Batas kesiapan

Source ini telah diperkeras dan diperiksa secara statis, tetapi belum boleh dianggap siap menerima data universitas sebelum test suite dijalankan terhadap PostgreSQL staging, build frontend berhasil pada Node yang didukung, browser end-to-end/UAT selesai, dan konfigurasi institusi dilengkapi. SSO/SIAKAD, notifikasi email/SMS, tanda tangan elektronik tersertifikasi, QR verifikasi surat, pemindaian malware, administrasi katalog/pemetaan prodi melalui UI, serta kebijakan retensi dan pemulihan bencana belum disediakan oleh source ini.
