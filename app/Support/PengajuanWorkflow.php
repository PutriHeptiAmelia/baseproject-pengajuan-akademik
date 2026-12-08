<?php

namespace App\Support;

use App\Models\StatusPengajuan;
use RuntimeException;

/**
 * Resolves workflow states by semantic code/name, never by row ordering.
 * Legacy databases may have different status IDs and urutan values.
 */
final class PengajuanWorkflow
{
    /** @var array<string, list<string>> */
    private const ALIASES = [
        'diajukan' => ['diajukan', 'menunggu_verifikasi_pa', 'menunggu_verifikasi_dosen_pa', 'menunggu_verifikasi', 'pending', 'submitted'],
        'revisi' => ['revisi', 'perlu_revisi', 'perlu_revisi_mahasiswa', 'revision_requested'],
        // The legacy database used the generic code/name "DISETUJUI" for the
        // Dosen PA decision. It is NOT the Kaprodi approval state.
        'diverifikasi_pa' => ['diverifikasi_pa', 'disetujui', 'menunggu_persetujuan_kaprodi', 'menunggu_verifikasi_kaprodi', 'verified_by_pa'],
        'disetujui_kaprodi' => ['disetujui_kaprodi', 'menunggu_pemrosesan_staff_akademik', 'menunggu_pemrosesan_staf_akademik', 'approved_by_kaprodi'],
        'diproses_staff' => ['diproses_staff', 'sedang_diproses_staff_akademik', 'sedang_diproses_staf_akademik', 'processing'],
        'selesai' => ['selesai', 'telah_selesai', 'completed', 'done'],
        'ditolak' => ['ditolak', 'pengajuan_ditolak', 'rejected'],
    ];

    /** @var array<string, list<string>> */
    private const NAME_ALIASES = [
        'diajukan' => ['diajukan', 'menunggu_verifikasi_pa', 'menunggu_verifikasi_dosen_pa', 'menunggu_verifikasi'],
        'revisi' => ['revisi', 'perlu_revisi', 'perlu_revisi_mahasiswa'],
        // In the supplied legacy database this label belongs to Dosen PA's
        // approval (the next step is Kaprodi).
        'diverifikasi_pa' => ['disetujui', 'diverifikasi_pa', 'menunggu_persetujuan_kaprodi', 'menunggu_verifikasi_kaprodi'],
        'disetujui_kaprodi' => ['disetujui_kaprodi', 'disetujui_oleh_kaprodi', 'menunggu_pemrosesan_staff_akademik', 'menunggu_pemrosesan_staf_akademik'],
        'diproses_staff' => ['diproses_staff', 'sedang_diproses_staff_akademik', 'sedang_diproses_staf_akademik'],
        'selesai' => ['selesai', 'telah_selesai'],
        'ditolak' => ['ditolak', 'pengajuan_ditolak'],
    ];

    /** @var array<string, int> */
    private const ORDER = [
        'diajukan' => 1,
        'revisi' => 2,
        'diverifikasi_pa' => 3,
        'disetujui_kaprodi' => 4,
        'diproses_staff' => 5,
        'selesai' => 6,
        'ditolak' => 7,
    ];

    public static function code(?StatusPengajuan $status): ?string
    {
        if (! $status) {
            return null;
        }

        $normalizedCode = self::normalize((string) $status->kode);
        foreach (self::ALIASES as $canonical => $aliases) {
            if (in_array($normalizedCode, $aliases, true)) {
                return $canonical;
            }
        }

        // Name-based aliases are safer than a positional fallback. A legacy
        // row may have urutan=4 while actually representing "Ditolak".
        $normalizedName = self::normalize((string) $status->nama);
        foreach (self::NAME_ALIASES as $canonical => $names) {
            if (in_array($normalizedName, $names, true)) {
                return $canonical;
            }
        }

        return $normalizedCode !== '' ? $normalizedCode : null;
    }

    public static function is(?StatusPengajuan $status, string $expectedCode): bool
    {
        return self::code($status) === $expectedCode;
    }

    public static function find(string $canonicalCode): StatusPengajuan
    {
        if (! isset(self::ALIASES[$canonicalCode], self::ORDER[$canonicalCode])) {
            throw new RuntimeException("Kode workflow '{$canonicalCode}' tidak dikenal.");
        }

        $statuses = StatusPengajuan::query()->orderBy('id')->get();

        // Prefer the exact canonical code, if the migration has normalized it.
        $status = $statuses->first(fn (StatusPengajuan $candidate): bool => self::normalize((string) $candidate->kode) === $canonicalCode);
        if ($status) {
            return $status;
        }

        // Otherwise, support known semantic aliases. Never guess by urutan.
        $status = $statuses->first(fn (StatusPengajuan $candidate): bool => self::code($candidate) === $canonicalCode);
        if ($status) {
            return $status;
        }

        throw new RuntimeException(
            "Status workflow '{$canonicalCode}' belum tersedia. Jalankan seluruh migration terbaru untuk menyiapkan status pengajuan."
        );
    }

    /** @return list<string> */
    public static function aliases(string $canonicalCode): array
    {
        return self::ALIASES[$canonicalCode] ?? [$canonicalCode];
    }

    public static function order(string $canonicalCode): ?int
    {
        return self::ORDER[$canonicalCode] ?? null;
    }

    public static function decisionTarget(string $role, string $decision): ?string
    {
        return match ([$role, $decision]) {
            ['dosen_pa', 'setuju'] => 'diverifikasi_pa',
            ['kaprodi', 'setuju'] => 'disetujui_kaprodi',
            ['dosen_pa', 'revisi'], ['kaprodi', 'revisi'] => 'revisi',
            ['dosen_pa', 'tolak'], ['kaprodi', 'tolak'] => 'ditolak',
            default => null,
        };
    }

    /**
     * Resolve all database IDs for one or more workflow codes. Exact canonical
     * rows are preferred so duplicate legacy aliases cannot corrupt dashboard
     * counts or filters.
     *
     * @param list<string> $canonicalCodes
     * @return list<int>
     */
    public static function idMap(): array
    {
        $statuses = StatusPengajuan::query()->orderBy('id')->get();
        $map = [];

        foreach (array_keys(self::ALIASES) as $canonicalCode) {
            $status = $statuses->first(fn (StatusPengajuan $candidate): bool => self::normalize((string) $candidate->kode) === $canonicalCode)
                ?? $statuses->first(fn (StatusPengajuan $candidate): bool => self::code($candidate) === $canonicalCode);

            $map[$canonicalCode] = $status ? (int) $status->id : null;
        }

        return $map;
    }

    /** @param list<string> $canonicalCodes
     *  @return list<int>
     */
    public static function idsFor(array $canonicalCodes): array
    {
        $map = self::idMap();
        $ids = [];

        foreach ($canonicalCodes as $canonicalCode) {
            if (isset($map[$canonicalCode])) {
                $ids[] = (int) $map[$canonicalCode];
            }
        }

        return array_values(array_unique($ids));
    }

    private static function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[\s-]+/', '_', $value) ?? $value;

        return trim($value, '_');
    }
}
