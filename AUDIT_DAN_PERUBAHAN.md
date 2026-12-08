# Laporan audit final — Sistem Pengajuan Akademik

Tanggal audit source: 8 Desember 2026. Basis audit adalah ZIP proyek terbaru yang diunggah pada percakapan ini. Pemeriksaan dilakukan terhadap source backend, route, migration, model, policy, seeder, UI TypeScript/React, Blade form, konfigurasi, serta test yang ada. Perubahan sebelumnya tidak diasumsikan benar tanpa pemeriksaan ulang.

## Temuan dan perbaikan

### 1. Ketidaksesuaian status workflow

**Temuan:** keputusan persetujuan pernah memilih status berdasarkan angka `urutan`. Pada database lama, `urutan = 4` merupakan `DITOLAK`, sehingga aksi Kaprodi `setuju` dapat menghasilkan status ditolak.

**Perbaikan:** `App\\Support\\PengajuanWorkflow` sekarang mengenali kode/alias/nama status secara semantik. `decisionTarget()` memetakan keputusan secara eksplisit:

- Dosen PA + `setuju` → `diverifikasi_pa`.
- Kaprodi + `setuju` → `disetujui_kaprodi`.
- Dosen PA/Kaprodi + `revisi` → `revisi`.
- Dosen PA/Kaprodi + `tolak` → `ditolak`.

Tidak ada fallback ke `urutan`. Migration `2026_12_08_130500_normalize_pengajuan_workflow_statuses.php` mengkanonisasi status, memindahkan referensi dari alias duplikat, membuat status yang belum ada, dan hanya memperbaiki pengajuan yang saat ini ditolak ketika keputusan terakhir memang `setuju` **dan** baris persetujuan juga menunjuk status ditolak.

### 2. Pembatasan akses Kaprodi

**Temuan:** query dashboard/daftar dan policy sebelumnya tidak membatasi Kaprodi berdasarkan program studi.

**Perbaikan:** migration `2026_12_08_160000_add_program_studi_scope_and_staff_role.php` menambahkan tabel `program_studi` dan `users.program_studi_id`. Dashboard, daftar, detail, dan policy Kaprodi membatasi data ke program studi yang sama. Akun yang belum dipetakan ditolak secara default (*fail-closed*). Detail pengajuan memuat `program_studi_id` dalam eager-loaded pemohon agar policy tahap kedua dapat melakukan pengecekan yang benar.

### 3. Pemisahan role staf akademik dan administrator

**Temuan:** role `admin` dipakai sekaligus untuk pekerjaan staf akademik dan administrasi sistem.

**Perbaikan:** role `staf_akademik` ditambahkan pada constraint PostgreSQL dan dikenali controller, policy, dashboard, seeder, dan tipe TypeScript. Staf dapat memproses/menyelesaikan pengajuan, sedangkan role `admin` dipertahankan untuk kewenangan administratif lintas data. Akun admin lama tidak otomatis diturunkan haknya; penetapan ulang role harus dilakukan secara terkontrol.

### 4. Validasi penugasan Dosen PA

**Temuan:** keberadaan `dosen_pa_id` saja dianggap cukup untuk mengizinkan pengajuan.

**Perbaikan:** halaman dan endpoint penyimpanan memeriksa bahwa relasi benar-benar menunjuk ke akun dengan role `dosen_pa`. Jika kedua pihak sudah dipetakan ke prodi, relasi lintas prodi ditolak.

### 5. Pembatasan Dosen PA berdasarkan program studi

**Temuan:** Dosen PA sebelumnya dapat memperoleh antrean melalui `dosen_pa_id` tanpa validasi pemetaan program studi.

**Perbaikan:** akses detail, review, daftar, dashboard, dan pembuatan pengajuan mensyaratkan mahasiswa dan Dosen PA berada pada program studi yang sama. Akun tanpa pemetaan ditutup secara *fail-closed* dan ditampilkan peringatan.

### 6. Formulir dan navigasi Blade/Inertia

**Temuan:** formulir `/pengajuan/create` merupakan Blade biasa, bukan halaman Inertia. Navigasi menggunakan Inertia Link dapat menyebabkan respons HTML Blade dianggap respons tidak valid.

**Perbaikan:** navigasi ke form menggunakan anchor browser biasa. Form mempunyai POST multipart dengan CSRF, validasi sisi klien, pemilihan kartu kategori, pencarian, validasi jumlah/ukuran/tipe file, indikator submit, dan pesan validasi. Perbaikan tambahan menyinkronkan `hidden` attribute dengan utility class Tailwind pada pesan hasil pencarian kosong.

### 7. Katalog jenis layanan

**Perbaikan:** migration katalog memasukkan 19 layanan awal secara idempotent (`insertOrIgnore`), termasuk tiga layanan dasar yang digunakan pada pengembangan baru. Tidak diperlukan `db:seed` di production untuk membuat katalog awal. Katalog dan persyaratan per layanan tetap harus disetujui unit akademik.

### 8. Progres tahap

**Temuan:** halaman detail menandai Dosen PA sebagai tahap aktif walaupun persetujuannya sudah selesai.

**Perbaikan:** progres memetakan status ke checkpoint yang sedang menunggu: status `diverifikasi_pa` menandai persetujuan Kaprodi, `disetujui_kaprodi`/`diproses_staff` menandai pemrosesan staf, dan `selesai` menandai tahap akhir.

### 9. Integritas riwayat akun

**Temuan:** fitur hapus akun generik dapat gagal pada foreign key atau menghilangkan atribusi audit bila akun sudah terlibat dalam pengajuan, persetujuan, riwayat status, atau menjadi Dosen PA mahasiswa lain.

**Perbaikan:** endpoint penghapusan memeriksa seluruh relasi tersebut sebelum logout/hapus. Akun yang masih terkait data akademik tidak dapat dihapus sendiri dan mendapat pesan yang meminta proses penonaktifan melalui administrator. UI menampilkan error akun.

### 10. Seeder dan artefak rilis

**Temuan:** seeder demo memakai password tetap untuk pengembangan dan ZIP awal memuat `.env`, `.git`, `public/hot`, build lama, cache, log, rekaman Inertia DevTools, serta direktori dependency platform tertentu.

**Perbaikan:** `DatabaseSeeder` tidak menjalankan seed apa pun pada production; `UserSeeder` melempar exception jika dipanggil di production. Paket rilis di bawah ini tidak menyertakan `.env`, `.git`, `vendor`, `node_modules`, build lama, `public/hot`, cache runtime, log, atau dokumen privat pengguna.

## Rangkaian test yang ditambahkan/diperbarui

- Alur penuh Dosen PA → Kaprodi → staf → dokumen hasil.
- Keputusan Kaprodi `setuju` harus menghasilkan `disetujui_kaprodi`, bukan `ditolak`.
- Keputusan `tolak` harus menghasilkan `ditolak`.
- Kaprodi hanya melihat dan memutuskan pengajuan dari program studinya.
- Detail Kaprodi harus mengirim `permissions.canReview = true` jika pemohon satu prodi dan statusnya tepat.
- Dosen PA lain atau Dosen PA yang belum dipetakan ke prodi yang sama tidak dapat membuka/memutuskan pengajuan mahasiswa.
- Mahasiswa tidak dapat membuat pengajuan ketika foreign key DPA menunjuk ke role yang salah.
- Pemohon dapat mengunduh dokumen privat miliknya; mahasiswa lain tidak dapat mengunduhnya.
- Akun dengan riwayat pengajuan tidak dapat menghapus diri sendiri.
- Status legacy `DISETUJUI` dan `DITOLAK` diuji tanpa bergantung pada nomor urutan.

## Hasil pemeriksaan yang benar-benar dijalankan

| Pemeriksaan | Hasil |
|---|---|
| PHP syntax check seluruh source PHP (termasuk `artisan`, `app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | Lulus — 92 file |
| Laravel route listing (`php artisan route:list --except-vendor`) | Lulus — 16 route terdaftar |
| Parser sintaks TypeScript/TSX (`transpileModule`, tanpa type resolution) | Lulus — 123 file; 0 syntax error |
| Parser sintaks JavaScript inline pada Blade form (`node --check`) | Lulus |
| Pemeriksaan semantik status dan target keputusan workflow (script PHP terpisah tanpa DB) | Lulus |
| Laravel PHPUnit/Pest feature/unit test | Tidak dapat dimulai: ekstensi PHP `DOMDocument` tidak tersedia |
| Test yang memerlukan database | Tidak dapat dijalankan: runtime audit tidak memiliki PDO PostgreSQL maupun SQLite |
| TypeScript typecheck (`npm run types:check`) | Tidak terverifikasi: instalasi dependency pada runtime audit tidak lengkap; deklarasi `@types` hilang |
| Frontend production build (`npm run build`) | Tidak terverifikasi: binary `vp` tidak tersedia setelah instalasi dependency terhenti |
| Browser E2E, penetrasi, load test, dan UAT universitas | Belum dilakukan pada lingkungan pengguna/staging |

Node runtime audit adalah `22.16.0`, sedangkan lockfile Vite+ mensyaratkan `^20.19.0 || ^22.18.0 || >=24.11.0`. Paket final menyertakan `.nvmrc` dengan `22.18.0` sebagai baseline.

## Hal yang masih menghalangi go-live universitas

Source code ini belum dapat dinyatakan *production-ready* untuk data institusi sebelum:

1. Seluruh mahasiswa, Dosen PA, dan Kaprodi dipetakan ke `program_studi_id` yang benar; Kaprodi tanpa pemetaan sengaja tidak melihat pengajuan.
2. Akun staf operasional dipindahkan dari `admin` ke `staf_akademik` setelah validasi kewenangan; admin harus dibatasi ke tim IT yang berwenang.
3. Uji feature dijalankan pada PostgreSQL staging dengan ekstensi PHP lengkap dan data yang disiapkan untuk UAT.
4. `npm ci`, `npm run types:check`, `npm run check`, dan `npm run build` berhasil pada Node yang didukung.
5. Browser E2E dan UAT mencakup mahasiswa, Dosen PA, Kaprodi, staf akademik, dan admin.
6. Integrasi SSO/SIAKAD, SMTP/notifikasi, tanda tangan elektronik, QR verifikasi surat, pemindaian malware, pengelolaan per-syarat layanan, backup terenkripsi, retensi/arsip, alerting, dan rencana pemulihan bencana ditetapkan serta diuji.

## Peringatan kredensial

ZIP sumber yang diunggah mengandung `.env`. File tersebut sengaja tidak disertakan dalam paket hasil. Perlakukan nilai `APP_KEY` dan kredensial database pada arsip asal sebagai pernah terekspos. Rotasi password database dan lakukan rotasi `APP_KEY` dalam maintenance window; rotasi key dapat mengakhiri sesi terenkripsi yang masih aktif. Jangan mengunggah `.env` lagi.
