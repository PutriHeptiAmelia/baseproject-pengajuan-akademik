<?php

use App\Models\Pengajuan;
use App\Models\StatusPengajuan;
use App\Models\User;

beforeEach(function () {
    if (! StatusPengajuan::query()->where('kode', 'diajukan')->exists()) {
        StatusPengajuan::query()->create([
            'kode' => 'diajukan',
            'nama' => 'Diajukan',
            'urutan' => 1,
        ]);
    }
});

test('akun dengan riwayat pengajuan tidak dapat menghapus diri sendiri', function () {
    $mahasiswa = User::factory()->mahasiswa()->create();
    Pengajuan::factory()->create(['user_id' => $mahasiswa->id]);

    $this->actingAs($mahasiswa)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasErrors('account');

    expect(User::query()->whereKey($mahasiswa->id)->exists())->toBeTrue();
    $this->assertAuthenticatedAs($mahasiswa);
});
