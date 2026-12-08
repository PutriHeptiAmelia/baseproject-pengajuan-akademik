# Perbaikan Logika Persetujuan Kaprodi

## Penyebab bug yang ditemukan

Rekaman request Inertia yang ada di proyek menunjukkan bahwa browser mengirim `keputusan: setuju` dan database menyimpan `persetujuan.keputusan = setuju` untuk Dosen PA maupun Kaprodi. Namun pengajuan berpindah ke status `DITOLAK` setelah persetujuan Kaprodi.

Penyebabnya ada pada resolver status lama: aplikasi mencoba mencari status `disetujui_kaprodi`, lalu memakai `urutan = 4` sebagai fallback. Pada database yang dilampirkan, justru baris `DITOLAK` yang mempunyai `urutan = 4`. Karena itu keputusan Kaprodi yang bernilai `setuju` tersimpan bersama status `DITOLAK`.

## Perubahan

1. Resolver workflow hanya mengenali status melalui kode atau nama semantik. `urutan` tidak lagi dipakai untuk menebak status.
2. Status legacy `DISETUJUI` dipetakan ke tahap selesai verifikasi Dosen PA (`diverifikasi_pa`), bukan persetujuan Kaprodi.
3. Target keputusan dipusatkan dan diuji: Dosen PA + Setuju -> `diverifikasi_pa`; Kaprodi + Setuju -> `disetujui_kaprodi`; Revisi -> `revisi`; Tolak -> `ditolak`.
4. Filter daftar dan ringkasan dashboard menggunakan ID status yang telah di-resolve secara semantik, tidak menggunakan `urutan`.
5. Migration `2026_12_08_130500_normalize_pengajuan_workflow_statuses.php` menormalkan status lama menjadi kode workflow kanonis dan membuat status yang belum ada.
6. Migration memperbaiki pengajuan yang saat ini berstatus Ditolak apabila keputusan verifikasi terakhir sebenarnya `setuju` dan peran pemberi keputusan adalah Dosen PA atau Kaprodi. Riwayat dan catatan persetujuannya ikut diselaraskan.
7. Bagian Catatan Verifikasi menampilkan status tujuan setelah setiap keputusan agar perbedaan keputusan dengan status hasil lebih mudah ditemukan.

## Cara memasang

1. Backup database PostgreSQL terlebih dahulu.
2. Ekstrak patch ke direktori utama Laravel (folder yang memiliki file `artisan`) dan izinkan file yang sama diganti.
3. Jalankan:

```bash
php artisan migrate --force
php artisan optimize:clear
```

4. Restart server Laravel dan Vite:

```bash
# Terminal Laravel
php artisan serve

# Terminal frontend
npm run dev
```

5. Refresh browser dengan `Ctrl + F5`.

Jangan jalankan `migrate:fresh`, `migrate:refresh`, atau menghapus tabel/database. Migration ini mempertahankan ID status lama dan foreign key pengajuan, persetujuan, serta riwayat.

## Verifikasi di PostgreSQL

Lihat daftar status:

```sql
SELECT id, kode, nama, urutan
FROM status_pengajuan
ORDER BY urutan NULLS LAST, id;
```

Pastikan tersedia kode kanonis `diajukan`, `revisi`, `diverifikasi_pa`, `disetujui_kaprodi`, `diproses_staff`, `selesai`, dan `ditolak`. Kode `ditolak` harus mempunyai urutan 7; urutan 4 harus mewakili `disetujui_kaprodi`.

Periksa status pengajuan demo:

```sql
SELECT p.nomor_pengajuan, s.kode, s.nama
FROM pengajuan p
JOIN status_pengajuan s ON s.id = p.status_pengajuan_id
WHERE p.nomor_pengajuan = 'DEMO-SKL-2026-001';
```

Bila keputusan terakhir yang tersimpan adalah Setuju oleh Kaprodi, hasil yang benar adalah `disetujui_kaprodi`, bukan `ditolak`.

Periksa catatan keputusan:

```sql
SELECT u.name AS pemberi_keputusan, ps.keputusan, s.kode AS status_tujuan, s.nama AS nama_status_tujuan
FROM persetujuan ps
JOIN users u ON u.id = ps.approver_id
JOIN status_pengajuan s ON s.id = ps.status_pengajuan_id
WHERE ps.pengajuan_id = (
    SELECT id FROM pengajuan WHERE nomor_pengajuan = 'DEMO-SKL-2026-001'
)
ORDER BY ps.tanggal_keputusan, ps.id;
```

Baris keputusan Kaprodi `setuju` harus memiliki `status_tujuan = disetujui_kaprodi`.

## Pengujian yang dilakukan di lingkungan audit

- PHP syntax check untuk file yang diubah: lulus.
- Laravel route listing: lulus, termasuk endpoint keputusan, proses staf, dan penyelesaian.
- TypeScript `tsc --noEmit`: lulus.
- Pemeriksaan logika langsung dengan data legacy `DISETUJUI` (urutan 3) dan `DITOLAK` (urutan 4): menghasilkan `diverifikasi_pa` dan `ditolak`; target Kaprodi + Setuju menghasilkan `disetujui_kaprodi`.
- PHPUnit/Pest belum dapat dijalankan karena runtime audit tidak memiliki ekstensi PHP DOM (`DOMDocument`).
- Production frontend build belum dapat dijalankan karena paket `vite-plus` dalam arsip tidak menyertakan native binding Linux; `npm run types:check` tetap lulus.
- Migration dan transaksi PostgreSQL perlu dikonfirmasi setelah dijalankan pada database lokal pengguna.

Migration bersifat forward-only (`down()` tidak menghapus status atau mengembalikan status lama) untuk menghindari kerusakan foreign key dan data permohonan.
