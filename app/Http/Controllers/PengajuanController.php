<?php

namespace App\Http\Controllers;

use App\Models\DokumenPengajuan;
use App\Models\JenisLayanan;
use App\Models\Pengajuan;
use App\Models\Persetujuan;
use App\Models\StatusPengajuan;
use App\Models\User;
use App\Support\PengajuanWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class PengajuanController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        Gate::authorize('viewAny', Pengajuan::class);

        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'menunggu', 'selesai', 'ditolak'], true)) {
            $statusFilter = 'all';
        }

        $query = Pengajuan::query()
            ->with(['pemohon:id,name,email,nomor_induk,dosen_pa_id', 'jenisLayanan:id,nama,kode', 'status:id,kode,nama,urutan'])
            ->latest('tanggal_pengajuan');

        if ($user->role === 'mahasiswa') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'dosen_pa') {
            if ($user->program_studi_id !== null) {
                $query->whereHas('pemohon', fn ($builder) => $builder
                    ->where('dosen_pa_id', $user->id)
                    ->where('program_studi_id', $user->program_studi_id));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->role === 'kaprodi') {
            if ($user->program_studi_id) {
                $query->whereHas('pemohon', fn ($builder) => $builder->where('program_studi_id', $user->program_studi_id));
            } else {
                // An unassigned Kaprodi must never see the entire university queue.
                $query->whereRaw('1 = 0');
            }
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nomor_pengajuan', 'ilike', '%'.$search.'%')
                    ->orWhereHas('pemohon', fn ($related) => $related
                        ->where('name', 'ilike', '%'.$search.'%')
                        ->orWhere('nomor_induk', 'ilike', '%'.$search.'%'))
                    ->orWhereHas('jenisLayanan', fn ($related) => $related->where('nama', 'ilike', '%'.$search.'%'))
                    ->orWhereHas('status', fn ($related) => $related->where('nama', 'ilike', '%'.$search.'%'));
            });
        }

        if ($statusFilter !== 'all') {
            $codes = match ($statusFilter) {
                'menunggu' => ['diajukan', 'diverifikasi_pa', 'disetujui_kaprodi', 'diproses_staff'],
                'selesai' => ['selesai'],
                'ditolak' => ['revisi', 'ditolak'],
            };
            $statusIds = PengajuanWorkflow::idsFor($codes);
            $query->whereIn('status_pengajuan_id', $statusIds);
        }

        /** @var LengthAwarePaginator $pengajuans */
        $pengajuans = $query->paginate(15)->withQueryString();

        return Inertia::render('Pengajuan/Index', [
            'pengajuans' => $pengajuans,
            'role' => $user->role,
            'filters' => ['search' => $search, 'status' => $statusFilter],
            'programScopeConfigured' => ! in_array($user->role, ['kaprodi', 'dosen_pa'], true) || $user->program_studi_id !== null,
        ]);
    }

    public function create(Request $request): \Illuminate\Contracts\View\View
    {
        Gate::authorize('create', Pengajuan::class);

        // Always render the form. Existing university accounts may not yet have
        // program_studi_id populated after the scope migration. Redirecting to
        // the index here made the "Buat Pengajuan Baru" action look broken.
        // Submission remains blocked in store() until the academic mapping is
        // valid, so no request can enter an unassigned approval queue.
        $hasValidDosenPa = $this->hasValidDosenPa($request->user());

        $jenisLayanans = JenisLayanan::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'deskripsi']);

        return view('pengajuan.create', compact('jenisLayanans', 'hasValidDosenPa'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pengajuan::class);

        if (! $this->hasValidDosenPa($request->user())) {
            return to_route('pengajuan.create')->withErrors([
                'pengajuan' => 'Pengajuan belum dapat dikirim karena akun mahasiswa dan Dosen PA belum dipetakan ke Program Studi yang sama. Hubungi administrator akademik untuk melengkapi pemetaan.',
            ])->withInput();
        }

        $validated = $request->validate([
            'jenis_layanan_id' => [
                'required',
                Rule::exists('jenis_layanan', 'id')->where('is_active', true),
            ],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'dokumen' => ['required', 'array', 'min:1', 'max:5'],
            'dokumen.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'jenis_layanan_id.exists' => 'Jenis layanan tidak tersedia atau sedang dinonaktifkan.',
            'dokumen.required' => 'Unggah minimal satu dokumen persyaratan.',
            'dokumen.*.mimes' => 'Dokumen harus berupa PDF, JPG, JPEG, atau PNG.',
            'dokumen.*.max' => 'Ukuran setiap dokumen maksimal 5 MB.',
        ]);

        $statusAwal = PengajuanWorkflow::find('diajukan');
        $storedPaths = [];

        try {
            $pengajuan = DB::transaction(function () use ($request, $validated, $statusAwal, &$storedPaths): Pengajuan {
                $nomor = $this->generateApplicationNumber();
                $pengajuan = Pengajuan::query()->create([
                    'nomor_pengajuan' => $nomor,
                    'user_id' => $request->user()->id,
                    'jenis_layanan_id' => $validated['jenis_layanan_id'],
                    'status_pengajuan_id' => $statusAwal->id,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'tanggal_pengajuan' => now(),
                ]);

                $this->storeDocuments($pengajuan, $validated['dokumen'], 'lampiran', $storedPaths);
                $this->recordStatusChange($pengajuan, null, $statusAwal, $request->user(), 'Pengajuan dibuat oleh mahasiswa.');

                return $pengajuan;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan berhasil dikirim dan masuk antrean verifikasi Dosen PA.']);

        return to_route('pengajuan.show', $pengajuan);
    }

    public function show(Request $request, Pengajuan $pengajuan): Response
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'pemohon:id,name,email,nomor_induk,phone,dosen_pa_id,program_studi_id',
            'pemohon.dosenPa:id,name,nomor_induk,email',
            'jenisLayanan:id,kode,nama,deskripsi',
            'status:id,kode,nama,urutan',
            'dokumen:id,pengajuan_id,nama_file,path_file,tipe_file,ukuran_file,kategori,created_at',
            'persetujuan.approver:id,name,role,nomor_induk',
            'persetujuan.statusPengajuan:id,kode,nama,urutan',
            'riwayatStatus' => fn ($query) => $query
                ->with(['statusLama:id,kode,nama', 'statusBaru:id,kode,nama', 'pengubah:id,name,role'])
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        $user = $request->user();
        $role = $user->role;
        $statusCode = PengajuanWorkflow::code($pengajuan->status);
        $isReviewer = in_array($role, ['dosen_pa', 'kaprodi'], true);
        $canReview = $isReviewer && $user->can('review', $pengajuan);
        $reviewMessage = null;

        if ($isReviewer && ! $canReview) {
            if ($role === 'dosen_pa' && (
                (int) $pengajuan->pemohon?->dosen_pa_id !== (int) $user->id
                || $user->program_studi_id === null
                || $pengajuan->pemohon?->program_studi_id === null
                || (int) $user->program_studi_id !== (int) $pengajuan->pemohon?->program_studi_id
            )) {
                $reviewMessage = 'Pengajuan ini tidak berada dalam penugasan dan Program Studi Anda. Pastikan data Dosen PA dan mahasiswa telah dipetakan dengan benar oleh bagian akademik.';
            } elseif ($role === 'dosen_pa') {
                $reviewMessage = 'Pengajuan ini belum berada pada tahap verifikasi Dosen PA. Status saat ini: '.($pengajuan->status?->nama ?? 'tidak diketahui').'.';
            } else {
                $reviewMessage = 'Pengajuan ini belum berada pada tahap persetujuan Kaprodi. Status saat ini: '.($pengajuan->status?->nama ?? 'tidak diketahui').'.';
            }
        }

        return Inertia::render('Pengajuan/Show', [
            'pengajuan' => $pengajuan,
            'permissions' => [
                'canReview' => $canReview,
                'isReviewer' => $isReviewer,
                'reviewMessage' => $reviewMessage,
                'reviewRole' => $role,
                'canProcess' => $user->can('process', $pengajuan),
                'canComplete' => $user->can('complete', $pengajuan),
                'canResubmit' => $user->can('resubmit', $pengajuan),
                'isStaff' => in_array($role, ['staf_akademik', 'admin'], true),
            ],
            'workflow' => [
                'statusCode' => $statusCode,
            ],
        ]);
    }

    public function review(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['setuju', 'revisi', 'tolak'])],
            'catatan' => ['nullable', 'string', 'max:3000'],
        ]);

        if (in_array($validated['keputusan'], ['revisi', 'tolak'], true) && blank($validated['catatan'] ?? null)) {
            return back()->withErrors(['catatan' => 'Catatan wajib diisi untuk permintaan revisi atau penolakan.']);
        }

        DB::transaction(function () use ($pengajuan, $request, $validated): void {
            $locked = Pengajuan::query()
                ->with(['status', 'pemohon'])
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            Gate::authorize('review', $locked);

            $targetCode = PengajuanWorkflow::decisionTarget(
                (string) $request->user()->role,
                (string) $validated['keputusan'],
            );

            abort_if($targetCode === null, 403);
            $targetStatus = PengajuanWorkflow::find($targetCode);
            $oldStatus = $locked->status;

            Persetujuan::query()->create([
                'pengajuan_id' => $locked->id,
                'approver_id' => $request->user()->id,
                'status_pengajuan_id' => $targetStatus->id,
                'keputusan' => $validated['keputusan'],
                'catatan' => $validated['catatan'] ?? null,
                'tanggal_keputusan' => now(),
            ]);

            $this->recordStatusChange($locked, $oldStatus, $targetStatus, $request->user(), $validated['catatan'] ?? null);
            $locked->update(['status_pengajuan_id' => $targetStatus->id, 'tanggal_selesai' => null]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Keputusan verifikasi berhasil disimpan.']);
        return back();
    }

    public function process(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        DB::transaction(function () use ($pengajuan, $request): void {
            $locked = Pengajuan::query()->with('status')->lockForUpdate()->findOrFail($pengajuan->id);
            Gate::authorize('process', $locked);

            $from = $locked->status;
            $to = PengajuanWorkflow::find('diproses_staff');

            $this->recordStatusChange($locked, $from, $to, $request->user(), 'Pengajuan mulai diproses oleh staf akademik.');
            $locked->update(['status_pengajuan_id' => $to->id]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan ditandai sedang diproses.']);
        return back();
    }

    public function complete(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'dokumen_hasil' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'dokumen_hasil.required' => 'Unggah dokumen hasil resmi sebelum menyelesaikan pengajuan.',
            'dokumen_hasil.mimes' => 'Dokumen hasil harus berupa PDF.',
            'dokumen_hasil.max' => 'Ukuran dokumen hasil maksimal 10 MB.',
        ]);

        $storedPaths = [];
        try {
            DB::transaction(function () use ($pengajuan, $request, $validated, &$storedPaths): void {
                $locked = Pengajuan::query()->with('status')->lockForUpdate()->findOrFail($pengajuan->id);
                Gate::authorize('complete', $locked);

                $from = $locked->status;
                $to = PengajuanWorkflow::find('selesai');
                $this->storeDocuments($locked, [$validated['dokumen_hasil']], 'hasil', $storedPaths);
                $this->recordStatusChange($locked, $from, $to, $request->user(), $validated['catatan'] ?? 'Dokumen hasil telah diterbitkan.');
                $locked->update([
                    'status_pengajuan_id' => $to->id,
                    'tanggal_selesai' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan telah diselesaikan dan dokumen hasil tersedia untuk diunduh.']);
        return back();
    }

    public function resubmit(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'dokumen' => ['nullable', 'array', 'max:5'],
            'dokumen.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        if (empty($validated['dokumen']) && blank($validated['keterangan'] ?? null)) {
            return back()->withErrors(['dokumen' => 'Tambahkan dokumen baru atau perbarui keterangan sebelum mengirim ulang.']);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($pengajuan, $request, $validated, &$storedPaths): void {
                $locked = Pengajuan::query()->with('status')->lockForUpdate()->findOrFail($pengajuan->id);
                Gate::authorize('resubmit', $locked);

                $from = $locked->status;
                $to = PengajuanWorkflow::find('diajukan');
                if (! empty($validated['dokumen'])) {
                    $this->storeDocuments($locked, $validated['dokumen'], 'lampiran', $storedPaths);
                }

                $this->recordStatusChange($locked, $from, $to, $request->user(), 'Mahasiswa mengirim ulang pengajuan setelah revisi.');
                $locked->update([
                    'status_pengajuan_id' => $to->id,
                    'keterangan' => $validated['keterangan'] ?? $locked->keterangan,
                    'tanggal_pengajuan' => now(),
                    'tanggal_selesai' => null,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perbaikan berhasil dikirim ulang untuk diverifikasi.']);
        return back();
    }

    public function download(Pengajuan $pengajuan, DokumenPengajuan $dokumen)
    {
        Gate::authorize('view', $pengajuan);
        abort_unless((int) $dokumen->pengajuan_id === (int) $pengajuan->id, 404);
        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->download($dokumen->path_file, $dokumen->nama_file, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function hasValidDosenPa(User $mahasiswa): bool
    {
        $dosenPa = $mahasiswa->dosenPa;

        if (! $dosenPa || $dosenPa->role !== 'dosen_pa') {
            return false;
        }

        // When both users are already mapped, prevent cross-program advisor links.
        return $mahasiswa->program_studi_id !== null
            && $dosenPa->program_studi_id !== null
            && (int) $mahasiswa->program_studi_id === (int) $dosenPa->program_studi_id;
    }

    private function generateApplicationNumber(): string
    {
        do {
            $number = 'PJN-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        } while (Pengajuan::query()->where('nomor_pengajuan', $number)->exists());

        return $number;
    }

    /** @param array<int, \Illuminate\Http\UploadedFile> $files
     *  @param array<int, string> $storedPaths
     */
    private function storeDocuments(Pengajuan $pengajuan, array $files, string $category, array &$storedPaths): void
    {
        foreach ($files as $file) {
            $path = $file->store('pengajuan/'.$pengajuan->id, 'local');
            if (! $path) {
                throw new RuntimeException('Dokumen gagal disimpan ke penyimpanan privat.');
            }

            $storedPaths[] = $path;
            $pengajuan->dokumen()->create([
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'tipe_file' => $file->getMimeType(),
                'ukuran_file' => (int) $file->getSize(),
                'kategori' => $category,
            ]);
        }
    }

    private function recordStatusChange(
        Pengajuan $pengajuan,
        ?StatusPengajuan $from,
        StatusPengajuan $to,
        User $actor,
        ?string $note = null,
    ): void {
        $pengajuan->riwayatStatus()->create([
            'status_lama_id' => $from?->id,
            'status_baru_id' => $to->id,
            'diubah_oleh' => $actor->id,
            'catatan' => $note,
        ]);
    }
}
