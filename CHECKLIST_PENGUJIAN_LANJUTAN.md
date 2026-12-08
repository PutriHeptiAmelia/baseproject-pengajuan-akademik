# Checklist test dan UAT

## Pemeriksaan otomatis pada lingkungan audit

- [x] `php -l` pada 82 file PHP di `app`, `bootstrap`, `config`, `database`, `routes`, dan `tests`.
- [x] `php artisan route:list --except-vendor` — 16 route terdaftar.
- [x] Parsing sintaks JavaScript inline pada Blade form dengan `node --check`.
- [x] Parsing sintaks TypeScript/TSX — 123 file, 0 syntax error. Ini bukan typecheck penuh.
- [x] Script terpisah memeriksa pemetaan semantik status legacy (`DISETUJUI`, `DITOLAK`, dan nama status) serta target keputusan tiap role.

## Belum dapat dijalankan pada lingkungan audit

- [ ] `php artisan test`: PHPUnit berhenti sebelum menjalankan test karena ekstensi PHP `DOMDocument` tidak tersedia.
- [ ] Integrasi database: runtime audit tidak menyediakan PDO PostgreSQL maupun SQLite; tidak ada koneksi ke database PostgreSQL lokal pengguna.
- [ ] `npm run types:check`: instalasi dependency pada runtime audit tidak lengkap; sejumlah `@types` tidak tersedia.
- [ ] `npm run check` dan `npm run build`: binary `vp`/Vite+ tidak tersedia karena instalasi dependency tidak selesai. Runtime audit Node 22.16.0 lebih rendah dari minimum lockfile Node 22.18.0.
- [ ] Browser E2E, pen test, load test, dan UAT universitas.

## Urutan UAT pada staging

### A. Provisioning dan batas akses

- [ ] Pastikan semua mahasiswa memiliki `program_studi_id` dan `dosen_pa_id` yang valid.
- [ ] Pastikan Dosen PA memiliki role `dosen_pa` dan penugasan mahasiswa sesuai data resmi.
- [ ] Pastikan Kaprodi memiliki `program_studi_id` yang benar.
- [ ] Kaprodi tanpa prodi harus melihat peringatan dan daftar kosong.
- [ ] Kaprodi prodi A tidak dapat melihat/memutuskan pengajuan mahasiswa prodi B.
- [ ] Staf akademik dapat melihat antrean lintas prodi tetapi hanya dapat memproses/menyelesaikan tahap yang sesuai.
- [ ] Role admin hanya diberikan kepada administrator sistem yang berwenang.

### B. Formulir mahasiswa

- [ ] Navigasi ke `/pengajuan/create` benar-benar berpindah halaman biasa, bukan dialog respons Inertia.
- [ ] Daftar 19 kategori tampil dan pencarian kategori bekerja.
- [ ] Form menolak pengiriman tanpa kategori atau dokumen.
- [ ] Form menerima 1–5 file PDF/JPG/JPEG/PNG dengan ukuran maksimal 5 MB per file.
- [ ] Form menolak tipe tidak diizinkan, file oversized, dan lebih dari 5 file.
- [ ] Backend tetap menolak kategori nonaktif atau file invalid walaupun validasi JavaScript dilewati.
- [ ] Mahasiswa tanpa Dosen PA yang valid tidak dapat mengirim pengajuan.
- [ ] Submit membuat nomor pengajuan, menyimpan lampiran privat, dan mencatat riwayat awal.
- [ ] Tombol Batal kembali ke daftar dan tombol Kirim menampilkan state loading.

### C. Workflow persetujuan

- [ ] Dosen PA yang ditugaskan dapat membuka tindakan hanya pada status `diajukan`.
- [ ] Dosen PA lain mendapat 403 saat membuka/memutuskan pengajuan.
- [ ] Dosen PA → Setuju → status `diverifikasi_pa`.
- [ ] Dosen PA → Minta Revisi dengan catatan → status `revisi`.
- [ ] Dosen PA → Tolak dengan alasan → status `ditolak`.
- [ ] Mahasiswa dapat membaca catatan revisi dan mengirim ulang.
- [ ] Kaprodi satu prodi dapat menyetujui status `diverifikasi_pa`.
- [ ] Kaprodi → Setuju → status `disetujui_kaprodi`, tidak boleh menjadi `ditolak`.
- [ ] Kaprodi → Minta Revisi/Tolak menghasilkan status yang benar dan catatan tersimpan.
- [ ] Staf akademik dapat memulai pemrosesan hanya pada status `disetujui_kaprodi`.
- [ ] Staf hanya dapat menyelesaikan status `diproses_staff` dan harus mengunggah PDF hasil.
- [ ] Riwayat, approver, keputusan, catatan, dan waktu konsisten di setiap tahap.

### D. Dokumen dan data

- [ ] Pemohon dapat mengunduh dokumen pengajuan miliknya.
- [ ] Mahasiswa lain tidak dapat mengunduh dokumen tersebut.
- [ ] Dosen PA/Kaprodi/staf hanya mengakses dokumen yang diizinkan oleh policy.
- [ ] Manipulasi ID route dokumen tidak dapat melewati pemeriksaan relasi.
- [ ] Dokumen berada di disk privat dan tidak dapat diakses melalui URL publik.
- [ ] Kegagalan transaksi tidak meninggalkan file orphan.
- [ ] Akun dengan pengajuan/persetujuan/riwayat/mahasiswa bimbingan tidak dapat menghapus diri sendiri.

### E. Operasional dan deployment

- [ ] Backup DB dan `storage/app/private` berhasil; restore diuji.
- [ ] `APP_DEBUG=false`, HTTPS, secure session cookie, SMTP, firewall dan rate limit reverse proxy aktif.
- [ ] Build production dan asset manifest tersedia.
- [ ] Permissions `storage/` dan `bootstrap/cache/` benar.
- [ ] SSO/identity, notifikasi, tanda tangan elektronik, malware scanning, retensi, monitoring, dan disaster recovery tervalidasi sesuai kebijakan universitas.

Jalankan UAT pada salinan data staging dengan pengguna uji. Jangan menguji skenario penolakan, penghapusan akun, atau migrasi koreksi pada data operasional aktif.
