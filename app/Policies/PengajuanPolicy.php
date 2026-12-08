<?php

namespace App\Policies;

use App\Models\Pengajuan;
use App\Models\User;
use App\Support\PengajuanWorkflow;

class PengajuanPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['mahasiswa', 'dosen_pa', 'kaprodi', 'staf_akademik', 'admin'], true);
    }

    public function view(User $user, Pengajuan $pengajuan): bool
    {
        return match ($user->role) {
            'mahasiswa' => (int) $pengajuan->user_id === (int) $user->id,
            'dosen_pa' => $this->belongsToDosenPaScope($user, $pengajuan),
            'kaprodi' => $this->belongsToProgramStudi($user, $pengajuan),
            'staf_akademik', 'admin' => true,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === 'mahasiswa';
    }

    public function review(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing(['status', 'pemohon']);

        if ($user->role === 'dosen_pa') {
            return $this->belongsToDosenPaScope($user, $pengajuan)
                && PengajuanWorkflow::is($pengajuan->status, 'diajukan');
        }

        return $user->role === 'kaprodi'
            && $this->belongsToProgramStudi($user, $pengajuan)
            && PengajuanWorkflow::is($pengajuan->status, 'diverifikasi_pa');
    }

    public function process(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('status');

        return in_array($user->role, ['staf_akademik', 'admin'], true)
            && PengajuanWorkflow::is($pengajuan->status, 'disetujui_kaprodi');
    }

    public function complete(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('status');

        return in_array($user->role, ['staf_akademik', 'admin'], true)
            && PengajuanWorkflow::is($pengajuan->status, 'diproses_staff');
    }

    public function resubmit(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('status');

        return $user->role === 'mahasiswa'
            && (int) $pengajuan->user_id === (int) $user->id
            && PengajuanWorkflow::is($pengajuan->status, 'revisi');
    }

    public function update(User $user, Pengajuan $pengajuan): bool
    {
        return $this->resubmit($user, $pengajuan);
    }

    public function delete(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('status');

        return $user->role === 'admin'
            && PengajuanWorkflow::is($pengajuan->status, 'diajukan');
    }

    public function approve(User $user, Pengajuan $pengajuan): bool
    {
        return $this->review($user, $pengajuan);
    }

    public function restore(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }

    public function forceDelete(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }

    private function belongsToDosenPaScope(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('pemohon');

        $dosenProgramId = $user->program_studi_id;
        $student = $pengajuan->pemohon;
        $studentProgramId = $student?->program_studi_id;

        // Fail closed: a Dosen PA must be mapped to the same study program as
        // the student, as well as explicitly assigned through dosen_pa_id.
        return $student !== null
            && (int) $student->dosen_pa_id === (int) $user->id
            && $dosenProgramId !== null
            && $studentProgramId !== null
            && (int) $dosenProgramId === (int) $studentProgramId;
    }

    private function belongsToProgramStudi(User $user, Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('pemohon');

        $kaprodiProgramId = $user->program_studi_id;
        $studentProgramId = $pengajuan->pemohon?->program_studi_id;

        // Fail closed: unassigned Kaprodi accounts and unassigned students
        // must not expose requests across study programs.
        return $kaprodiProgramId !== null
            && $studentProgramId !== null
            && (int) $kaprodiProgramId === (int) $studentProgramId;
    }
}
