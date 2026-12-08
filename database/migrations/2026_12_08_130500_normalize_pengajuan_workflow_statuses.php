<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array{name: string, order: int}> */
    private array $definitions = [
        'diajukan' => ['name' => 'Menunggu Verifikasi Dosen PA', 'order' => 1],
        'revisi' => ['name' => 'Perlu Revisi Mahasiswa', 'order' => 2],
        'diverifikasi_pa' => ['name' => 'Menunggu Persetujuan Kaprodi', 'order' => 3],
        'disetujui_kaprodi' => ['name' => 'Menunggu Pemrosesan Staf Akademik', 'order' => 4],
        'diproses_staff' => ['name' => 'Sedang Diproses Staf Akademik', 'order' => 5],
        'selesai' => ['name' => 'Selesai', 'order' => 6],
        'ditolak' => ['name' => 'Ditolak', 'order' => 7],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('status_pengajuan')) {
            return;
        }

        // First identify legacy rows by semantic code/name. Never infer a
        // status solely from urutan: the uploaded database had DITOLAK at 4.
        $groups = [];
        foreach (DB::table('status_pengajuan')->orderBy('id')->get(['id', 'kode', 'nama']) as $row) {
            $canonical = $this->canonicalCode((string) $row->kode, (string) $row->nama);
            if ($canonical !== null) {
                $groups[$canonical][] = (int) $row->id;
            }
        }

        $statusIds = [];
        foreach ($this->definitions as $code => $definition) {
            $candidateIds = $groups[$code] ?? [];
            $keeperId = null;

            if ($candidateIds !== []) {
                // Prefer an already-canonical row; otherwise preserve the
                // oldest matching legacy row and therefore its foreign keys.
                foreach ($candidateIds as $candidateId) {
                    $candidateCode = DB::table('status_pengajuan')->where('id', $candidateId)->value('kode');
                    if ((string) $candidateCode === $code) {
                        $keeperId = $candidateId;
                        break;
                    }
                }
                $keeperId ??= $candidateIds[0];

                DB::table('status_pengajuan')->where('id', $keeperId)->update([
                    'kode' => $code,
                    'nama' => $definition['name'],
                    'urutan' => $definition['order'],
                ]);

                foreach ($candidateIds as $duplicateId) {
                    if ($duplicateId === $keeperId) {
                        continue;
                    }

                    $this->moveStatusReferences($duplicateId, $keeperId);
                    // Keep the legacy row for traceability, but prevent the
                    // application from resolving it as a second active state.
                    DB::table('status_pengajuan')->where('id', $duplicateId)->update([
                        'kode' => 'legacy_'.$duplicateId,
                        'nama' => 'Status lama (digabungkan)',
                        'urutan' => null,
                    ]);
                }
            } else {
                $keeperId = (int) DB::table('status_pengajuan')->insertGetId([
                    'kode' => $code,
                    'nama' => $definition['name'],
                    'urutan' => $definition['order'],
                ]);
            }

            $statusIds[$code] = $keeperId;
        }

        // Repair applications affected by the previous bug: the latest
        // approval was explicitly "setuju", but the row was stored as Ditolak
        // because the application selected a status by urutan=4.
        $this->repairMisroutedApprovals($statusIds);
    }

    /**
     * This migration normalizes live workflow references and repairs records.
     * Rolling it back by deleting these states would corrupt existing requests,
     * so it intentionally has no destructive down operation.
     */
    public function down(): void
    {
        // Intentionally forward-only; see comment above.
    }

    private function canonicalCode(string $code, string $name): ?string
    {
        $code = $this->normalize($code);
        $name = $this->normalize($name);

        $codeAliases = [
            'diajukan' => 'diajukan',
            'menunggu_verifikasi_pa' => 'diajukan',
            'menunggu_verifikasi_dosen_pa' => 'diajukan',
            'menunggu_verifikasi' => 'diajukan',
            'pending' => 'diajukan',
            'revisi' => 'revisi',
            'perlu_revisi' => 'revisi',
            'perlu_revisi_mahasiswa' => 'revisi',
            // Legacy "DISETUJUI" is the Dosen PA checkpoint, not Kaprodi's.
            'disetujui' => 'diverifikasi_pa',
            'diverifikasi_pa' => 'diverifikasi_pa',
            'menunggu_persetujuan_kaprodi' => 'diverifikasi_pa',
            'menunggu_verifikasi_kaprodi' => 'diverifikasi_pa',
            'verified_by_pa' => 'diverifikasi_pa',
            'disetujui_kaprodi' => 'disetujui_kaprodi',
            'disetujui_oleh_kaprodi' => 'disetujui_kaprodi',
            'menunggu_pemrosesan_staff_akademik' => 'disetujui_kaprodi',
            'menunggu_pemrosesan_staf_akademik' => 'disetujui_kaprodi',
            'approved_by_kaprodi' => 'disetujui_kaprodi',
            'diproses_staff' => 'diproses_staff',
            'sedang_diproses_staff_akademik' => 'diproses_staff',
            'sedang_diproses_staf_akademik' => 'diproses_staff',
            'processing' => 'diproses_staff',
            'selesai' => 'selesai',
            'telah_selesai' => 'selesai',
            'completed' => 'selesai',
            'done' => 'selesai',
            'ditolak' => 'ditolak',
            'pengajuan_ditolak' => 'ditolak',
            'rejected' => 'ditolak',
        ];

        if (isset($codeAliases[$code])) {
            return $codeAliases[$code];
        }

        $nameAliases = [
            'diajukan' => 'diajukan',
            'menunggu_verifikasi_dosen_pa' => 'diajukan',
            'menunggu_verifikasi_pa' => 'diajukan',
            'perlu_revisi' => 'revisi',
            'perlu_revisi_mahasiswa' => 'revisi',
            'revisi' => 'revisi',
            'disetujui' => 'diverifikasi_pa',
            'menunggu_persetujuan_kaprodi' => 'diverifikasi_pa',
            'menunggu_verifikasi_kaprodi' => 'diverifikasi_pa',
            'menunggu_pemrosesan_staff_akademik' => 'disetujui_kaprodi',
            'menunggu_pemrosesan_staf_akademik' => 'disetujui_kaprodi',
            'disetujui_kaprodi' => 'disetujui_kaprodi',
            'sedang_diproses_staff_akademik' => 'diproses_staff',
            'sedang_diproses_staf_akademik' => 'diproses_staff',
            'diproses_staff' => 'diproses_staff',
            'selesai' => 'selesai',
            'telah_selesai' => 'selesai',
            'ditolak' => 'ditolak',
            'pengajuan_ditolak' => 'ditolak',
        ];

        return $nameAliases[$name] ?? null;
    }

    private function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[\s-]+/u', '_', $value) ?? $value;

        return trim($value, '_');
    }

    private function moveStatusReferences(int $fromId, int $toId): void
    {
        if (Schema::hasTable('pengajuan') && Schema::hasColumn('pengajuan', 'status_pengajuan_id')) {
            DB::table('pengajuan')->where('status_pengajuan_id', $fromId)->update(['status_pengajuan_id' => $toId]);
        }

        if (Schema::hasTable('persetujuan') && Schema::hasColumn('persetujuan', 'status_pengajuan_id')) {
            DB::table('persetujuan')->where('status_pengajuan_id', $fromId)->update(['status_pengajuan_id' => $toId]);
        }

        if (Schema::hasTable('riwayat_status')) {
            if (Schema::hasColumn('riwayat_status', 'status_lama_id')) {
                DB::table('riwayat_status')->where('status_lama_id', $fromId)->update(['status_lama_id' => $toId]);
            }
            if (Schema::hasColumn('riwayat_status', 'status_baru_id')) {
                DB::table('riwayat_status')->where('status_baru_id', $fromId)->update(['status_baru_id' => $toId]);
            }
        }
    }

    /** @param array<string, int> $statusIds */
    private function repairMisroutedApprovals(array $statusIds): void
    {
        if (! Schema::hasTable('pengajuan') || ! Schema::hasTable('persetujuan') || ! Schema::hasTable('users')) {
            return;
        }

        $rejectedId = $statusIds['ditolak'] ?? null;
        if (! $rejectedId) {
            return;
        }

        $applications = DB::table('pengajuan')
            ->where('status_pengajuan_id', $rejectedId)
            ->get(['id']);

        foreach ($applications as $application) {
            $latestApproval = DB::table('persetujuan')
                ->join('users', 'users.id', '=', 'persetujuan.approver_id')
                ->where('persetujuan.pengajuan_id', $application->id)
                ->orderByDesc('persetujuan.tanggal_keputusan')
                ->orderByDesc('persetujuan.id')
                ->first([
                    'persetujuan.id',
                    'persetujuan.approver_id',
                    'persetujuan.keputusan',
                    'persetujuan.status_pengajuan_id',
                    'users.role as approver_role',
                ]);

            if (! $latestApproval
                || $latestApproval->keputusan !== 'setuju'
                || (int) $latestApproval->status_pengajuan_id !== (int) $rejectedId) {
                continue;
            }

            $targetCode = match ($latestApproval->approver_role) {
                'dosen_pa' => 'diverifikasi_pa',
                'kaprodi' => 'disetujui_kaprodi',
                default => null,
            };
            $targetId = $targetCode ? ($statusIds[$targetCode] ?? null) : null;

            if (! $targetId) {
                continue;
            }

            DB::table('pengajuan')->where('id', $application->id)->update([
                'status_pengajuan_id' => $targetId,
                'tanggal_selesai' => null,
            ]);

            DB::table('persetujuan')->where('id', $latestApproval->id)->update([
                'status_pengajuan_id' => $targetId,
            ]);

            if (Schema::hasTable('riwayat_status')) {
                $history = DB::table('riwayat_status')
                    ->where('pengajuan_id', $application->id)
                    ->where('diubah_oleh', $latestApproval->approver_id)
                    ->where('status_baru_id', $rejectedId)
                    ->orderByDesc('id')
                    ->first(['id']);

                if ($history) {
                    DB::table('riwayat_status')->where('id', $history->id)->update([
                        'status_baru_id' => $targetId,
                    ]);
                }
            }
        }
    }
};
