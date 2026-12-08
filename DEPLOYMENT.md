# Panduan deployment — Sistem Pengajuan Akademik

Panduan ini untuk staging/produksi berbasis PostgreSQL. Deployment produksi harus dikerjakan bersama unit TI dan pemilik proses akademik universitas.

## 1. Persyaratan server

- PHP 8.3+ dan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `pdo_pgsql`, `tokenizer`, `xml`.
- PostgreSQL (gunakan akun database khusus aplikasi, bukan superuser).
- Composer 2.
- Node.js `^20.19.0 || ^22.18.0 || >=24.11.0`; baseline paket ini `22.18.0` (`.nvmrc`). npm 10.9+.
- Nginx/Apache, HTTPS/TLS, firewall, backup storage dan database.
- Document root harus mengarah ke folder `public/`, bukan root proyek.

## 2. Instalasi bersih

1. Siapkan database PostgreSQL dan akun aplikasi dengan hak minimum yang diperlukan.
2. Salin `.env.example` menjadi `.env`, kemudian set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, kredensial PostgreSQL, SMTP, dan konfigurasi cookie HTTPS. Jangan menyimpan secrets pada Git.
3. Pasang dependencies dan build aset:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

4. Buat `APP_KEY` unik untuk instalasi ini (sekali saja sebelum dipakai), lalu migrasikan:

   ```bash
   php artisan key:generate
   php artisan migrate --force
   ```

   Jangan jalankan `php artisan db:seed --force` di production. `DatabaseSeeder` akan berhenti tanpa menambahkan akun demo, dan `UserSeeder` menolak berjalan di production. Migration menyediakan status dan katalog layanan awal.

5. Atur izin tulis untuk `storage/` dan `bootstrap/cache/` bagi user PHP-FPM.
6. Jalankan optimasi:

   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

7. Reload PHP-FPM/web server dan pastikan TLS, redirect HTTP→HTTPS, dan trusted proxy sudah benar.

## 3. Variabel `.env` penting

Gunakan environment variables/secrets manager. Contoh berikut tidak berisi kredensial:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portal-akademik.example.ac.id
APP_TIMEZONE=Asia/Jakarta
LOG_LEVEL=warning
DB_CONNECTION=pgsql
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
FILESYSTEM_DISK=local
MAIL_MAILER=smtp
```

Lengkapi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, serta detail SMTP di secret manager. SMTP belum otomatis tersedia pada contoh `.env`; reset password/email verification membutuhkan mail transport yang berfungsi.

## 4. Upgrade database yang telah berisi data

1. Backup PostgreSQL dan seluruh `storage/app/private`.
2. Uji perubahan pada salinan staging terlebih dahulu.
3. Terapkan source baru tetapi pertahankan `.env`, `vendor`, `node_modules`, file konfigurasi server, dan data private milik instalasi yang berjalan.
4. Jalankan:

   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   php artisan migrate:status
   ```

5. Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau menghapus tabel.

Migration katalog bersifat idempotent dan tidak menghapus pilihan layanan yang sudah ada. Migration kategori dokumen tidak menggandakan kolom jika sudah tersedia. Migration status mengkanonisasi kode lama dan memperbaiki kasus penolakan salah tertentu bila rekaman persetujuan terakhir menyatakan `setuju` serta persetujuan itu memang menunjuk status `ditolak`.

## 5. Provisioning data universitas

Migration membuat tabel `program_studi` dan kolom `users.program_studi_id`, tetapi tidak dapat menebak pemetaan institusi. Sebelum mengaktifkan Kaprodi:

- Buat baris program studi resmi sesuai data akademik.
- Set `program_studi_id` untuk mahasiswa, Dosen PA, dan Kaprodi sesuai data master resmi. Dosen PA dan mahasiswa bimbingannya harus berada pada program studi yang sama; jika salah satu belum dipetakan, antrean Dosen PA akan tertutup.
- Pastikan `mahasiswa.dosen_pa_id` menunjuk ke akun dengan role `dosen_pa` yang benar dan prodi sama. Akun Dosen PA tanpa prodi maupun mahasiswa yang belum dipetakan tidak akan mendapat akses antrean.
- Set akun petugas pemroses menjadi `staf_akademik`; jangan mengubah akun IT yang memang membutuhkan role `admin`.
- Gunakan provisioning tervalidasi/SSO, bukan akun contoh dari seeder.

Contoh SQL untuk satu prodi (ubah kode/email sesuai data resmi, jalankan setelah backup dan review):

```sql
INSERT INTO program_studi (kode, nama, is_active, created_at, updated_at)
VALUES ('TI', 'Teknik Informatika', TRUE, NOW(), NOW())
ON CONFLICT (kode) DO UPDATE
SET nama = EXCLUDED.nama, is_active = TRUE, updated_at = NOW();

-- Hubungkan Kaprodi, mahasiswa, dan dosen PA sesuai daftar resmi.
UPDATE users
SET program_studi_id = (SELECT id FROM program_studi WHERE kode = 'TI')
WHERE email IN ('kaprodi-ti@kampus.ac.id', 'dosen-pa-1@kampus.ac.id');

UPDATE users
SET program_studi_id = (SELECT id FROM program_studi WHERE kode = 'TI')
WHERE nomor_induk IN ('NPM_MAHASISWA_1', 'NPM_MAHASISWA_2');

-- Hanya untuk petugas yang memang merupakan staf pemroses, bukan admin IT.
UPDATE users SET role = 'staf_akademik'
WHERE email = 'petugas-akademik@kampus.ac.id' AND role = 'admin';
```

Periksa hasilnya sebelum membuka akses Kaprodi. Akun Kaprodi tanpa `program_studi_id` sengaja tidak dapat melihat atau memutuskan pengajuan. Pengajuan milik mahasiswa yang belum dipetakan juga tidak akan muncul pada panel Kaprodi.

## 6. Penyimpanan dokumen

Disk `local` diarahkan ke `storage/app/private`. Semua download melewati controller yang memeriksa izin pemohon/role dan relasi dokumen-pengajuan. Jangan membuat symlink publik ke `storage/app/private` atau memindahkannya ke document root. Backup file privat secara terenkripsi dan uji restore.

Pemindaian malware sebelum file diterima belum diintegrasikan. Sebelum go-live, pasang pemindaian malware (misalnya melalui layanan/daemon yang dikelola unit TI), batas kuota storage, kebijakan retensi, dan prosedur penanganan dokumen berbahaya.

## 7. Queue, mail, monitoring, backup

- Konfigurasikan SMTP yang dikelola universitas untuk reset password dan email verifikasi. Notifikasi bisnis untuk tiap perubahan status belum diintegrasikan.
- Jika queue dipakai, jalankan `php artisan queue:work --tries=3 --timeout=90` melalui Supervisor/systemd dan monitor kegagalannya.
- Kirim log ke layanan terpusat, pantau 4xx/5xx, kapasitas storage, DB connections, dan antrean worker.
- Backup harian PostgreSQL serta `storage/app/private`; enkripsi backup, simpan off-site, dan lakukan simulasi pemulihan berkala.

## 8. Checklist go-live

- [ ] Seluruh akun dibuat dari sumber identitas resmi; tidak ada password demo.
- [ ] Mapping prodi dan Dosen PA diverifikasi dengan data master.
- [ ] Role staf akademik/admin direview dan least privilege diterapkan.
- [ ] Uji workflow penuh pada PostgreSQL staging (setuju, revisi, tolak, pemrosesan, dokumen hasil).
- [ ] Uji IDOR: mahasiswa lain, Dosen PA lain, Kaprodi prodi berbeda, dan dokumen lintas pengajuan.
- [ ] `php artisan test` lulus; `npm ci`, `npm run check`, `npm run types:check`, dan `npm run build` lulus pada runtime yang sesuai.
- [ ] Browser E2E, accessibility, load test, security/penetration test, dan UAT telah ditandatangani pemilik proses.
- [ ] SSO/SIAKAD, SMTP/notifikasi, tanda tangan elektronik/QR, persyaratan dokumen per layanan, malware scan, retensi, backup dan disaster recovery telah disepakati dan diuji.
- [ ] HTTPS, `APP_DEBUG=false`, secure cookies, firewall, rate limit reverse proxy, monitoring, serta alerting aktif.

## 9. Batasan source saat ini

Aplikasi belum menyediakan UI administrasi untuk CRUD program studi, mapping pengguna, atau pengelolaan persyaratan dinamis tiap layanan. Integrasi SSO/LDAP/SIAKAD, notifikasi email/WhatsApp terkait workflow, tanda tangan elektronik tersertifikasi, QR verifikasi surat, malware scanning, dan manajemen retensi/arsip belum diimplementasikan. Karena itu paket ini merupakan kandidat staging yang telah diperkeras, bukan sertifikasi bahwa sistem sudah siap dipakai universitas tanpa pekerjaan integrasi dan UAT di atas.
