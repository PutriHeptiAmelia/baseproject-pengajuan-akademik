<?php

use App\Models\DokumenPengajuan;
use App\Models\JenisLayanan;
use App\Models\Pengajuan;
use App\Models\Persetujuan;
use App\Models\ProgramStudi;
use App\Models\StatusPengajuan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->programStudi = ProgramStudi::factory()->create();

    foreach ([
        ['kode' => 'diajukan', 'nama' => 'Menunggu Verifikasi Dosen PA', 'urutan' => 1],
        ['kode' => 'revisi', 'nama' => 'Perlu Revisi Mahasiswa', 'urutan' => 2],
        ['kode' => 'diverifikasi_pa', 'nama' => 'Menunggu Persetujuan Kaprodi', 'urutan' => 3],
        ['kode' => 'disetujui_kaprodi', 'nama' => 'Menunggu Pemrosesan Staf Akademik', 'urutan' => 4],
        ['kode' => 'diproses_staff', 'nama' => 'Sedang Diproses Staf Akademik', 'urutan' => 5],
        ['kode' => 'selesai', 'nama' => 'Selesai', 'urutan' => 6],
        ['kode' => 'ditolak', 'nama' => 'Ditolak', 'urutan' => 7],
    ] as $status) {
        StatusPengajuan::query()->updateOrCreate(
            ['kode' => $status['kode']],
            ['nama' => $status['nama'], 'urutan' => $status['urutan']],
        );
    }

    $this->layanan = JenisLayanan::query()->create([
        'kode' => 'TEST-SKAK',
        'nama' => 'Surat Keterangan Aktif Kuliah',
        'deskripsi' => 'Surat keterangan status mahasiswa aktif.',
        'is_active' => true,
    ]);
});

test('mahasiswa tidak dapat membuka detail pengajuan milik mahasiswa lain', function () {
    $pemilik = User::factory()->mahasiswa()->create();
    $pengunjung = User::factory()->mahasiswa()->create();
    $pengajuan = Pengajuan::factory()->create(['user_id' => $pemilik->id]);

    $this->actingAs($pengunjung)
        ->get(route('pengajuan.show', $pengajuan))
        ->assertForbidden();
});

test('dosen PA hanya dapat melihat pengajuan mahasiswa bimbingannya', function () {
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosen->id, 'program_studi_id' => $this->programStudi->id]);
    $mahasiswaLain = User::factory()->mahasiswa()->create();
    $pengajuanMilikBimbingan = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);
    $pengajuanLain = Pengajuan::factory()->create(['user_id' => $mahasiswaLain->id]);

    $this->actingAs($dosen)->get(route('pengajuan.show', $pengajuanMilikBimbingan))->assertOk();
    $this->actingAs($dosen)->get(route('pengajuan.show', $pengajuanLain))->assertForbidden();
});

test('hanya mahasiswa yang dapat membuat pengajuan', function () {
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);

    $this->actingAs($dosen)
        ->get(route('pengajuan.create'))
        ->assertForbidden();
});

test('mahasiswa dapat mengirim pengajuan dengan lampiran privat', function () {
    Storage::fake('local');
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosen->id, 'program_studi_id' => $this->programStudi->id]);

    $response = $this->actingAs($mahasiswa)->post(route('pengajuan.store'), [
        'jenis_layanan_id' => $this->layanan->id,
        'keterangan' => 'Untuk keperluan administrasi kampus.',
        'dokumen' => [UploadedFile::fake()->createWithContent('krs.pdf', "%PDF-1.4\nContoh berkas\n")],
    ]);

    $response->assertRedirect();
    $pengajuan = Pengajuan::query()->where('user_id', $mahasiswa->id)->firstOrFail();
    expect($pengajuan->status()->value('kode'))->toBe('diajukan');
    expect($pengajuan->riwayatStatus()->count())->toBe(1);

    $dokumen = DokumenPengajuan::query()->where('pengajuan_id', $pengajuan->id)->firstOrFail();
    expect($dokumen->kategori)->toBe('lampiran');
    Storage::disk('local')->assertExists($dokumen->path_file);
});

test('detail pengajuan menampilkan izin tindakan verifikasi untuk Dosen PA yang ditugaskan', function () {
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosen->id, 'program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diajukan')->value('id'),
    ]);

    $this->actingAs($dosen)
        ->get(route('pengajuan.show', $pengajuan))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengajuan/Show')
            ->where('permissions.canReview', true)
            ->where('permissions.isReviewer', true)
            ->where('workflow.statusCode', 'diajukan')
        );
});

test('dosen PA dapat meneruskan pengajuan mahasiswa bimbingannya ke kaprodi', function () {
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosen->id, 'program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diajukan')->value('id'),
    ]);

    $this->actingAs($dosen)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Dokumen telah diperiksa.',
    ])->assertRedirect();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('diverifikasi_pa');
    expect(Persetujuan::query()->where('pengajuan_id', $pengajuan->id)->count())->toBe(1);
    expect($pengajuan->riwayatStatus()->count())->toBe(1);
});

test('dosen PA lain tidak dapat memutuskan pengajuan yang bukan mahasiswa bimbingannya', function () {
    $dosenTerdaftar = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $dosenLain = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosenTerdaftar->id, 'program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diajukan')->value('id'),
    ]);

    $this->actingAs($dosenLain)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Tidak berwenang.',
    ])->assertForbidden();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('diajukan');
    expect(Persetujuan::query()->where('pengajuan_id', $pengajuan->id)->exists())->toBeFalse();
});

test('permintaan revisi dari Dosen PA wajib menyertakan catatan', function () {
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $dosen->id, 'program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diajukan')->value('id'),
    ]);

    $this->actingAs($dosen)
        ->from(route('pengajuan.show', $pengajuan))
        ->post(route('pengajuan.review', $pengajuan), ['keputusan' => 'revisi', 'catatan' => ''])
        ->assertSessionHasErrors('catatan');

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('diajukan');
    expect(Persetujuan::query()->where('pengajuan_id', $pengajuan->id)->exists())->toBeFalse();
});

test('alur pengajuan dapat diselesaikan dari verifikasi hingga dokumen hasil', function () {
    Storage::fake('local');
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $this->programStudi->id]);
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $this->programStudi->id]);
    $staff = User::factory()->stafAkademik()->create();
    $mahasiswa = User::factory()->mahasiswa()->create([
        'dosen_pa_id' => $dosen->id,
        'program_studi_id' => $this->programStudi->id,
    ]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diajukan')->value('id'),
    ]);

    $this->actingAs($dosen)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Lampiran sesuai.',
    ])->assertRedirect();

    $this->actingAs($kaprodi)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Disetujui untuk diproses.',
    ])->assertRedirect();

    $this->actingAs($staff)->post(route('pengajuan.process', $pengajuan))->assertRedirect();

    $this->actingAs($staff)->post(route('pengajuan.complete', $pengajuan), [
        'dokumen_hasil' => UploadedFile::fake()->create('surat-hasil.pdf', 32, 'application/pdf'),
        'catatan' => 'Dokumen hasil diterbitkan.',
    ])->assertRedirect();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('selesai');
    expect($pengajuan->fresh()->tanggal_selesai)->not->toBeNull();
    expect($pengajuan->riwayatStatus()->count())->toBe(4);

    $approvalResults = Persetujuan::query()
        ->where('pengajuan_id', $pengajuan->id)
        ->with('statusPengajuan')
        ->orderBy('id')
        ->get();
    expect($approvalResults)->toHaveCount(2)
        ->and($approvalResults[0]->keputusan)->toBe('setuju')
        ->and($approvalResults[0]->statusPengajuan->kode)->toBe('diverifikasi_pa')
        ->and($approvalResults[1]->keputusan)->toBe('setuju')
        ->and($approvalResults[1]->statusPengajuan->kode)->toBe('disetujui_kaprodi');

    $hasil = DokumenPengajuan::query()
        ->where('pengajuan_id', $pengajuan->id)
        ->where('kategori', 'hasil')
        ->firstOrFail();
    Storage::disk('local')->assertExists($hasil->path_file);
});


test('kaprodi memilih tolak menghasilkan status ditolak, bukan status persetujuan', function () {
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $this->programStudi->id]);
    $statusPa = StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->firstOrFail();
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => $statusPa->id,
    ]);

    $this->actingAs($kaprodi)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'tolak',
        'catatan' => 'Persyaratan tidak memenuhi ketentuan layanan.',
    ])->assertRedirect();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('ditolak')
        ->and(Persetujuan::query()->where('pengajuan_id', $pengajuan->id)->latest('id')->value('keputusan'))->toBe('tolak');
});

test('kaprodi tidak dapat melihat atau memutuskan pengajuan dari program studi lain', function () {
    $prodiLain = ProgramStudi::factory()->create();
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $prodiLain->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->value('id'),
    ]);

    $this->actingAs($kaprodi)->get(route('pengajuan.show', $pengajuan))->assertForbidden();
    $this->actingAs($kaprodi)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Tidak boleh menyeberang prodi.',
    ])->assertForbidden();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('diverifikasi_pa');
});


test('detail pengajuan memuat program studi pemohon sehingga Kaprodi prodi yang sama dapat menyetujui', function () {
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->value('id'),
    ]);

    $this->actingAs($kaprodi)
        ->get(route('pengajuan.show', $pengajuan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengajuan/Show')
            ->where('permissions.canReview', true)
            ->where('permissions.reviewRole', 'kaprodi')
        );
});


test('keputusan setuju Kaprodi mengirim pengajuan ke staf akademik dan tidak ke status ditolak', function () {
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $this->programStudi->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $this->programStudi->id]);
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'jenis_layanan_id' => $this->layanan->id,
        'status_pengajuan_id' => StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->value('id'),
    ]);

    $this->actingAs($kaprodi)->post(route('pengajuan.review', $pengajuan), [
        'keputusan' => 'setuju',
        'catatan' => 'Persetujuan Kaprodi untuk diteruskan ke staf akademik.',
    ])->assertRedirect();

    expect($pengajuan->fresh()->status()->value('kode'))->toBe('disetujui_kaprodi')
        ->and($pengajuan->fresh()->status()->value('kode'))->not->toBe('ditolak')
        ->and(Persetujuan::query()->where('pengajuan_id', $pengajuan->id)->latest('id')->value('keputusan'))->toBe('setuju');
});


test('mahasiswa tidak dapat membuat pengajuan jika foreign key dosen PA menunjuk ke role yang salah', function () {
    $bukanDosenPa = User::factory()->mahasiswa()->create();
    $mahasiswa = User::factory()->mahasiswa()->create(['dosen_pa_id' => $bukanDosenPa->id]);

    $this->actingAs($mahasiswa)
        ->get(route('pengajuan.create'))
        ->assertRedirect(route('pengajuan.index'))
        ->assertSessionHasErrors('pengajuan');
});


test('pemohon dapat mengunduh dokumen miliknya melalui endpoint privat', function () {
    Storage::fake('local');
    $mahasiswa = User::factory()->mahasiswa()->create();
    $pengajuan = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);
    $file = UploadedFile::fake()->create('kartu-rencana-studi.pdf', 12, 'application/pdf');
    $path = $file->store('pengajuan/'.$pengajuan->id, 'local');
    $dokumen = DokumenPengajuan::query()->create([
        'pengajuan_id' => $pengajuan->id,
        'nama_file' => 'kartu-rencana-studi.pdf',
        'path_file' => $path,
        'tipe_file' => 'application/pdf',
        'ukuran_file' => 12 * 1024,
        'kategori' => 'lampiran',
    ]);

    $this->actingAs($mahasiswa)
        ->get(route('pengajuan.dokumen.download', [$pengajuan, $dokumen]))
        ->assertOk()
        ->assertDownload('kartu-rencana-studi.pdf');
});

test('mahasiswa lain tidak dapat mengunduh dokumen pengajuan yang bukan miliknya', function () {
    Storage::fake('local');
    $pemilik = User::factory()->mahasiswa()->create();
    $pengunjung = User::factory()->mahasiswa()->create();
    $pengajuan = Pengajuan::factory()->create(['user_id' => $pemilik->id]);
    $file = UploadedFile::fake()->create('lampiran.pdf', 10, 'application/pdf');
    $path = $file->store('pengajuan/'.$pengajuan->id, 'local');
    $dokumen = DokumenPengajuan::query()->create([
        'pengajuan_id' => $pengajuan->id,
        'nama_file' => 'lampiran.pdf',
        'path_file' => $path,
        'tipe_file' => 'application/pdf',
        'ukuran_file' => 10 * 1024,
        'kategori' => 'lampiran',
    ]);

    $this->actingAs($pengunjung)
        ->get(route('pengajuan.dokumen.download', [$pengajuan, $dokumen]))
        ->assertForbidden();
});
