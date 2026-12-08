<?php

use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Models\StatusPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([
        ['kode' => 'diajukan', 'nama' => 'Diajukan', 'urutan' => 1],
        ['kode' => 'revisi', 'nama' => 'Perlu Revisi', 'urutan' => 2],
        ['kode' => 'diverifikasi_pa', 'nama' => 'Menunggu Persetujuan Kaprodi', 'urutan' => 3],
        ['kode' => 'disetujui_kaprodi', 'nama' => 'Menunggu Pemrosesan Staf', 'urutan' => 4],
        ['kode' => 'diproses_staff', 'nama' => 'Sedang Diproses', 'urutan' => 5],
        ['kode' => 'selesai', 'nama' => 'Selesai', 'urutan' => 6],
        ['kode' => 'ditolak', 'nama' => 'Ditolak', 'urutan' => 7],
    ] as $status) {
        StatusPengajuan::query()->updateOrCreate(
            ['kode' => $status['kode']],
            ['nama' => $status['nama'], 'urutan' => $status['urutan']],
        );
    }
});

it('mahasiswa bisa melihat pengajuannya sendiri tetapi tidak milik orang lain', function () {
    $mahasiswa = User::factory()->mahasiswa()->create();
    $mahasiswaLain = User::factory()->mahasiswa()->create();
    $milikSendiri = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);
    $milikOrangLain = Pengajuan::factory()->create(['user_id' => $mahasiswaLain->id]);

    expect($mahasiswa->can('view', $milikSendiri))->toBeTrue();
    expect($mahasiswa->can('view', $milikOrangLain))->toBeFalse();
});

it('kaprodi pada prodi yang sama serta staf akademik dapat melihat pengajuan', function () {
    $program = ProgramStudi::factory()->create();
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $program->id]);
    $pengajuan = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $program->id]);

    expect($kaprodi->can('view', $pengajuan))->toBeTrue();
    expect(User::factory()->stafAkademik()->create()->can('view', $pengajuan))->toBeTrue();
    expect(User::factory()->admin()->create()->can('view', $pengajuan))->toBeTrue();
});

it('kaprodi tanpa penugasan program studi atau dari prodi lain tidak dapat melihat pengajuan', function () {
    $programA = ProgramStudi::factory()->create();
    $programB = ProgramStudi::factory()->create();
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $programA->id]);
    $pengajuan = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);

    expect(User::factory()->kaprodi()->create()->can('view', $pengajuan))->toBeFalse();
    expect(User::factory()->kaprodi()->create(['program_studi_id' => $programB->id])->can('view', $pengajuan))->toBeFalse();
});

it('hanya mahasiswa yang dapat membuat pengajuan', function () {
    expect(User::factory()->mahasiswa()->create()->can('create', Pengajuan::class))->toBeTrue();
    expect(User::factory()->dosenPa()->create()->can('create', Pengajuan::class))->toBeFalse();
});

it('dosen PA dapat memverifikasi pengajuan mahasiswa bimbingannya yang berstatus diajukan', function () {
    $program = ProgramStudi::factory()->create();
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $program->id]);
    $mahasiswa = User::factory()->mahasiswa()->create([
        'dosen_pa_id' => $dosen->id,
        'program_studi_id' => $program->id,
    ]);
    $statusDiajukan = StatusPengajuan::query()->where('kode', 'diajukan')->firstOrFail();
    $pengajuan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'status_pengajuan_id' => $statusDiajukan->id,
    ]);

    expect($dosen->can('review', $pengajuan))->toBeTrue();
});

it('dosen PA tidak dapat memverifikasi pengajuan mahasiswa lain atau tahap yang sudah lewat', function () {
    $program = ProgramStudi::factory()->create();
    $dosen = User::factory()->dosenPa()->create(['program_studi_id' => $program->id]);
    $dosenLain = User::factory()->dosenPa()->create(['program_studi_id' => $program->id]);
    $mahasiswa = User::factory()->mahasiswa()->create([
        'dosen_pa_id' => $dosen->id,
        'program_studi_id' => $program->id,
    ]);
    $statusDiajukan = StatusPengajuan::query()->where('kode', 'diajukan')->firstOrFail();
    $statusKaprodi = StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->firstOrFail();

    $pengajuanBimbingan = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'status_pengajuan_id' => $statusDiajukan->id,
    ]);
    $pengajuanTahapLanjut = Pengajuan::factory()->create([
        'user_id' => $mahasiswa->id,
        'status_pengajuan_id' => $statusKaprodi->id,
    ]);

    expect($dosenLain->can('review', $pengajuanBimbingan))->toBeFalse();
    expect($dosen->can('review', $pengajuanTahapLanjut))->toBeFalse();
});

it('kaprodi hanya dapat memberi keputusan setelah verifikasi dosen PA pada program studinya', function () {
    $program = ProgramStudi::factory()->create();
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $program->id]);
    $mahasiswa = User::factory()->mahasiswa()->create(['program_studi_id' => $program->id]);
    $statusKaprodi = StatusPengajuan::query()->where('kode', 'diverifikasi_pa')->firstOrFail();
    $statusDiajukan = StatusPengajuan::query()->where('kode', 'diajukan')->firstOrFail();

    $siapDisetujui = Pengajuan::factory()->create(['user_id' => $mahasiswa->id, 'status_pengajuan_id' => $statusKaprodi->id]);
    $belumDiverifikasi = Pengajuan::factory()->create(['user_id' => $mahasiswa->id, 'status_pengajuan_id' => $statusDiajukan->id]);

    expect($kaprodi->can('review', $siapDisetujui))->toBeTrue();
    expect($kaprodi->can('review', $belumDiverifikasi))->toBeFalse();
});

it('staf akademik hanya dapat memproses pada tahap yang tepat', function () {
    $staff = User::factory()->stafAkademik()->create();
    $menungguProses = StatusPengajuan::query()->where('kode', 'disetujui_kaprodi')->firstOrFail();
    $sedangProses = StatusPengajuan::query()->where('kode', 'diproses_staff')->firstOrFail();

    $pengajuan = Pengajuan::factory()->create(['status_pengajuan_id' => $menungguProses->id]);
    $pengajuanSelesai = Pengajuan::factory()->create(['status_pengajuan_id' => $sedangProses->id]);

    expect($staff->can('process', $pengajuan))->toBeTrue();
    expect($staff->can('complete', $pengajuanSelesai))->toBeTrue();
});


it('daftar pengajuan Kaprodi hanya berisi mahasiswa pada program studinya', function () {
    $programA = ProgramStudi::factory()->create();
    $programB = ProgramStudi::factory()->create();
    $kaprodi = User::factory()->kaprodi()->create(['program_studi_id' => $programA->id]);
    $mahasiswaA = User::factory()->mahasiswa()->create(['program_studi_id' => $programA->id]);
    $mahasiswaB = User::factory()->mahasiswa()->create(['program_studi_id' => $programB->id]);

    Pengajuan::factory()->create(['user_id' => $mahasiswaA->id]);
    Pengajuan::factory()->create(['user_id' => $mahasiswaB->id]);

    $this->actingAs($kaprodi)
        ->get(route('pengajuan.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('role', 'kaprodi')
            ->where('programScopeConfigured', true)
            ->has('pengajuans.data', 1)
        );
});


it('dosen PA tanpa pemetaan prodi atau dari prodi lain tidak dapat melihat pengajuan', function () {
    $programA = ProgramStudi::factory()->create();
    $programB = ProgramStudi::factory()->create();
    $dosenA = User::factory()->dosenPa()->create(['program_studi_id' => $programA->id]);
    $dosenTidakDipetakan = User::factory()->dosenPa()->create();
    $mahasiswa = User::factory()->mahasiswa()->create([
        'dosen_pa_id' => $dosenA->id,
        'program_studi_id' => $programA->id,
    ]);
    $pengajuan = Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);
    $dosenB = User::factory()->dosenPa()->create(['program_studi_id' => $programB->id]);

    expect($dosenA->can('view', $pengajuan))->toBeTrue()
        ->and($dosenB->can('view', $pengajuan))->toBeFalse()
        ->and($dosenTidakDipetakan->can('view', $pengajuan))->toBeFalse();
});
