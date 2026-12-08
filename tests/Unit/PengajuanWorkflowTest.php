<?php

use App\Models\StatusPengajuan;
use App\Support\PengajuanWorkflow;
use Tests\TestCase;

uses(TestCase::class);

test('status lama dengan kode berbeda tetap dikenali dari alias', function () {
    $status = new StatusPengajuan([
        'kode' => 'menunggu_verifikasi_pa',
        'nama' => 'Diajukan',
        'urutan' => 1,
    ]);

    expect(PengajuanWorkflow::code($status))->toBe('diajukan')
        ->and(PengajuanWorkflow::is($status, 'diajukan'))->toBeTrue();
});

test('status legacy DISETUJUI berarti lolos verifikasi Dosen PA, bukan persetujuan Kaprodi', function () {
    $status = new StatusPengajuan([
        'kode' => 'DISETUJUI',
        'nama' => 'Disetujui',
        'urutan' => 3,
    ]);

    expect(PengajuanWorkflow::code($status))->toBe('diverifikasi_pa')
        ->and(PengajuanWorkflow::is($status, 'diverifikasi_pa'))->toBeTrue()
        ->and(PengajuanWorkflow::is($status, 'disetujui_kaprodi'))->toBeFalse();
});

test('kode DITOLAK tetap ditolak meskipun nomor urutnya bertabrakan dengan urutan persetujuan Kaprodi', function () {
    $status = new StatusPengajuan([
        'kode' => 'DITOLAK',
        'nama' => 'Ditolak',
        'urutan' => 4,
    ]);

    expect(PengajuanWorkflow::code($status))->toBe('ditolak')
        ->and(PengajuanWorkflow::is($status, 'ditolak'))->toBeTrue()
        ->and(PengajuanWorkflow::is($status, 'disetujui_kaprodi'))->toBeFalse();
});

test('status generik dikenali dari nama, bukan ditebak dari nomor urutan', function () {
    $status = new StatusPengajuan([
        'kode' => 'status_awal_layanan',
        'nama' => 'Menunggu Verifikasi Dosen PA',
        'urutan' => 4,
    ]);

    expect(PengajuanWorkflow::code($status))->toBe('diajukan');
});

test('pengajuan dengan kode dan nama yang tidak dikenal tidak dipetakan berdasarkan urutan', function () {
    $status = new StatusPengajuan([
        'kode' => 'status_tidak_dikenal',
        'nama' => 'Status Arsip Lama',
        'urutan' => 4,
    ]);

    expect(PengajuanWorkflow::code($status))->toBe('status_tidak_dikenal')
        ->and(PengajuanWorkflow::is($status, 'disetujui_kaprodi'))->toBeFalse();
});

test('setiap role memiliki target status persetujuan yang eksplisit', function () {
    expect(PengajuanWorkflow::decisionTarget('dosen_pa', 'setuju'))->toBe('diverifikasi_pa')
        ->and(PengajuanWorkflow::decisionTarget('kaprodi', 'setuju'))->toBe('disetujui_kaprodi')
        ->and(PengajuanWorkflow::decisionTarget('kaprodi', 'revisi'))->toBe('revisi')
        ->and(PengajuanWorkflow::decisionTarget('kaprodi', 'tolak'))->toBe('ditolak')
        ->and(PengajuanWorkflow::decisionTarget('mahasiswa', 'setuju'))->toBeNull();
});
