<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\User;
use App\Support\PengajuanWorkflow;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $role = $user->role;
        $statusIdMap = PengajuanWorkflow::idMap();
        $id = fn (string $code): ?int => $statusIdMap[$code] ?? null;
        $ids = fn (array $codes): array => collect($codes)->map(fn ($code) => $id($code))->filter()->values()->all();

        if ($role === 'mahasiswa') {
            $base = Pengajuan::query()->where('user_id', $user->id);
            $stats = [
                'total' => (clone $base)->count(),
                'menunggu' => (clone $base)->whereIn('status_pengajuan_id', $ids(['diajukan', 'diverifikasi_pa', 'disetujui_kaprodi', 'diproses_staff']))->count(),
                'selesai' => (clone $base)->where('status_pengajuan_id', $id('selesai'))->count(),
                'revisi' => (clone $base)->whereIn('status_pengajuan_id', $ids(['revisi', 'ditolak']))->count(),
            ];

            return Inertia::render('dashboard', [
                'role' => $role,
                'stats' => $stats,
                'recentPengajuans' => (clone $base)->with(['pemohon:id,name,nomor_induk', 'jenisLayanan:id,nama,kode', 'status:id,kode,nama,urutan'])
                    ->latest('tanggal_pengajuan')->take(5)->get(),
                'extra' => [
                    'dosenPa' => $user->dosenPa ? [
                        'name' => $user->dosenPa->name,
                        'nip' => $user->dosenPa->nomor_induk,
                        'email' => $user->dosenPa->email,
                    ] : null,
                ],
            ]);
        }

        if ($role === 'dosen_pa') {
            $base = Pengajuan::query();
            if ($user->program_studi_id !== null) {
                $base->whereHas('pemohon', fn ($query) => $query
                    ->where('dosen_pa_id', $user->id)
                    ->where('program_studi_id', $user->program_studi_id));
            } else {
                $base->whereRaw('1 = 0');
            }
            $queue = (clone $base)->where('status_pengajuan_id', $id('diajukan'));
            $assignedStudents = User::query()->where('role', 'mahasiswa')->where('dosen_pa_id', $user->id);
            if ($user->program_studi_id !== null) {
                $assignedStudents->where('program_studi_id', $user->program_studi_id);
            } else {
                $assignedStudents->whereRaw('1 = 0');
            }

            return Inertia::render('dashboard', [
                'role' => $role,
                'programScopeConfigured' => $user->program_studi_id !== null,
                'stats' => [
                    'antrean' => (clone $queue)->count(),
                    'totalMahasiswa' => (clone $assignedStudents)->count(),
                    'diverifikasi' => (clone $base)->whereIn('status_pengajuan_id', $ids(['diverifikasi_pa', 'disetujui_kaprodi', 'diproses_staff', 'selesai']))->count(),
                    'totalPengajuan' => (clone $base)->count(),
                ],
                'recentPengajuans' => (clone $queue)->with(['pemohon:id,name,email,nomor_induk', 'jenisLayanan:id,nama,kode', 'status:id,kode,nama,urutan', 'dokumen'])
                    ->latest('tanggal_pengajuan')->take(6)->get(),
                'extra' => [
                    'antreanCount' => (clone $queue)->count(),
                    'mahasiswaBimbingan' => (clone $assignedStudents)
                        ->select(['id', 'name', 'nomor_induk', 'email'])->orderBy('name')->take(5)->get(),
                ],
            ]);
        }

        if ($role === 'kaprodi') {
            $base = Pengajuan::query();
            if ($user->program_studi_id) {
                $base->whereHas('pemohon', fn ($query) => $query->where('program_studi_id', $user->program_studi_id));
            } else {
                // Fail closed until the Kaprodi account is mapped to a study program.
                $base->whereRaw('1 = 0');
            }
            $queue = (clone $base)->where('status_pengajuan_id', $id('diverifikasi_pa'));

            return Inertia::render('dashboard', [
                'role' => $role,
                'programScopeConfigured' => $user->program_studi_id !== null,
                'stats' => [
                    'antrean' => (clone $queue)->count(),
                    'totalProdi' => (clone $base)->count(),
                    'disetujui' => (clone $base)->whereIn('status_pengajuan_id', $ids(['disetujui_kaprodi', 'diproses_staff', 'selesai']))->count(),
                    'ditolak' => (clone $base)->where('status_pengajuan_id', $id('ditolak'))->count(),
                ],
                'recentPengajuans' => (clone $queue)->with(['pemohon:id,name,email,nomor_induk', 'jenisLayanan:id,nama,kode', 'status:id,kode,nama,urutan', 'dokumen'])
                    ->latest('tanggal_pengajuan')->take(6)->get(),
                'extra' => ['antreanCount' => (clone $queue)->count()],
            ]);
        }

        abort_unless(in_array($role, ['staf_akademik', 'admin'], true), 403);

        $base = Pengajuan::query();
        $queue = (clone $base)->whereIn('status_pengajuan_id', $ids(['disetujui_kaprodi', 'diproses_staff']));

        return Inertia::render('dashboard', [
            'role' => $role,
            'stats' => [
                'antrean' => (clone $base)->where('status_pengajuan_id', $id('disetujui_kaprodi'))->count(),
                'sedangProses' => (clone $base)->where('status_pengajuan_id', $id('diproses_staff'))->count(),
                'selesai' => (clone $base)->where('status_pengajuan_id', $id('selesai'))->count(),
                'total' => (clone $base)->count(),
            ],
            'recentPengajuans' => (clone $queue)->with(['pemohon:id,name,email,nomor_induk', 'jenisLayanan:id,nama,kode', 'status:id,kode,nama,urutan', 'dokumen'])
                ->latest('tanggal_pengajuan')->take(6)->get(),
            'extra' => ['antreanCount' => (clone $base)->where('status_pengajuan_id', $id('disetujui_kaprodi'))->count()],
        ]);
    }
}
