import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Check,
    Download,
    FileCheck2,
    FileText,
    GraduationCap,
    History,
    Info,
    LoaderCircle,
    LockKeyhole,
    ShieldCheck,
    UserRound,
    RotateCcw,
    XCircle,
} from 'lucide-react';
import { useMemo } from 'react';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem, PengajuanItem } from '@/types';

interface Props {
    pengajuan: PengajuanItem;
    permissions: {
        canReview: boolean;
        canProcess: boolean;
        canComplete: boolean;
        canResubmit: boolean;
        isStaff: boolean;
        isReviewer: boolean;
        reviewMessage: string | null;
        reviewRole: 'dosen_pa' | 'kaprodi' | string;
    };
    workflow: { statusCode: string | null };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengajuan', href: '/pengajuan' },
    { title: 'Detail Pengajuan', href: '#' },
];

const workflowSteps = [
    { code: 'diajukan', title: 'Diajukan', owner: 'Mahasiswa' },
    { code: 'diverifikasi_pa', title: 'Verifikasi Dosen PA', owner: 'Dosen PA' },
    { code: 'disetujui_kaprodi', title: 'Persetujuan Kaprodi', owner: 'Kaprodi' },
    { code: 'diproses_staff', title: 'Pemrosesan', owner: 'Staf Akademik' },
    { code: 'selesai', title: 'Selesai', owner: 'Staf Akademik' },
];

const statusTone: Record<string, string> = {
    diajukan: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    diverifikasi_pa: 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300',
    disetujui_kaprodi: 'border-violet-500/30 bg-violet-500/10 text-violet-700 dark:text-violet-300',
    diproses_staff: 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300',
    selesai: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    revisi: 'border-orange-500/30 bg-orange-500/10 text-orange-700 dark:text-orange-300',
    ditolak: 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300',
};

function formatDate(value?: string | null, withTime = false): string {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    }).format(date);
}

function formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export default function Show({ pengajuan, permissions, workflow }: Props) {
    const reviewForm = useForm({ keputusan: 'setuju', catatan: '' });
    const completeForm = useForm<{ dokumen_hasil: File | null; catatan: string }>({
        dokumen_hasil: null,
        catatan: '',
    });
    const resubmitForm = useForm<{ keterangan: string; dokumen: File[] }>({
        keterangan: pengajuan.keterangan ?? '',
        dokumen: [],
    });

    const currentCode = workflow.statusCode ?? pengajuan.status?.kode ?? 'diajukan';
    // Status means the last completed checkpoint / next pending work.
    // Example: after Dosen PA approves (diverifikasi_pa), Kaprodi is the
    // active stage—not Dosen PA again.
    const progress = useMemo(() => {
        const stageByStatus: Record<string, number> = {
            diajukan: 0,
            diverifikasi_pa: 2,
            disetujui_kaprodi: 3,
            diproses_staff: 3,
            selesai: 4,
        };

        if (currentCode === 'revisi' || currentCode === 'ditolak') return null;
        return stageByStatus[currentCode] ?? 0;
    }, [currentCode]);

    const documents = pengajuan.dokumen ?? [];
    const attachments = documents.filter((document) => document.kategori !== 'hasil');
    const resultDocuments = documents.filter((document) => document.kategori === 'hasil');
    const studentNpm = pengajuan.pemohon?.nomor_induk ?? '—';

    const submitReview = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (reviewForm.data.keputusan !== 'setuju' && !reviewForm.data.catatan.trim()) {
            reviewForm.setError('catatan', 'Catatan wajib diisi untuk permintaan revisi atau penolakan.');
            return;
        }
        reviewForm.clearErrors();
        reviewForm.post(`/pengajuan/${pengajuan.id}/keputusan`, {
            preserveScroll: true,
            onSuccess: () => reviewForm.reset(),
        });
    };

    const submitCompletion = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        completeForm.post(`/pengajuan/${pengajuan.id}/selesai`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => completeForm.reset(),
        });
    };

    const submitResubmission = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        resubmitForm.patch(`/pengajuan/${pengajuan.id}/kirim-ulang`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Detail ${pengajuan.nomor_pengajuan}`} />
            <main className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-start gap-3">
                        <Button variant="outline" size="icon" asChild className="mt-1 shrink-0 rounded-xl">
                            <Link href="/pengajuan" aria-label="Kembali ke daftar pengajuan"><ArrowLeft className="size-4" /></Link>
                        </Button>
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-muted-foreground">Rincian Permohonan</p>
                                <span className={`rounded-full border px-2.5 py-1 text-xs font-semibold ${statusTone[currentCode] ?? 'border-border bg-muted text-muted-foreground'}`}>
                                    {pengajuan.status?.nama ?? 'Status tidak tersedia'}
                                </span>
                            </div>
                            <h1 className="mt-1 break-all text-2xl font-bold tracking-tight sm:text-3xl">{pengajuan.nomor_pengajuan}</h1>
                            <p className="mt-1 text-sm text-muted-foreground">{pengajuan.jenis_layanan?.nama ?? 'Layanan akademik'}</p>
                        </div>
                    </div>
                </header>

                {progress !== null ? (
                    <section className="rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6" aria-label="Progres pengajuan">
                        <div className="mb-5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="font-semibold">Progres Pengajuan</h2>
                                <p className="text-xs text-muted-foreground">Setiap tahap akan tercatat pada riwayat aktivitas.</p>
                            </div>
                            <span className="text-sm font-semibold text-primary">Tahap {progress + 1} dari {workflowSteps.length}</span>
                        </div>
                        <ol className="grid gap-4 sm:grid-cols-5">
                            {workflowSteps.map((step, index) => {
                                const done = index <= progress;
                                const active = index === progress;
                                return (
                                    <li key={step.code} className="flex items-start gap-3 sm:block">
                                        <div className={`flex size-9 shrink-0 items-center justify-center rounded-full border ${done ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-muted text-muted-foreground'}`}>
                                            {index < progress ? <CheckCircle2 className="size-4" /> : <span className="text-xs font-bold">{index + 1}</span>}
                                        </div>
                                        <div className="sm:mt-3">
                                            <p className={`text-sm font-semibold ${active ? 'text-primary' : done ? 'text-foreground' : 'text-muted-foreground'}`}>{step.title}</p>
                                            <p className="text-xs text-muted-foreground">{step.owner}</p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                    </section>
                ) : (
                    <section className={`rounded-2xl border p-4 ${currentCode === 'revisi' ? 'border-orange-500/30 bg-orange-500/5' : 'border-rose-500/30 bg-rose-500/5'}`}>
                        <div className="flex items-start gap-3">
                            <Info className="mt-0.5 size-5 shrink-0 text-current" />
                            <div>
                                <h2 className="font-semibold">{currentCode === 'revisi' ? 'Pengajuan memerlukan perbaikan' : 'Pengajuan ditolak'}</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Periksa catatan verifikator pada bagian riwayat, kemudian tindak lanjuti sesuai instruksi.</p>
                            </div>
                        </div>
                    </section>
                )}

                {permissions.canReview && (
                    <section id="tindakan-verifikasi" className="scroll-mt-6 rounded-2xl border-2 border-primary/30 bg-primary/5 p-5 shadow-sm sm:p-6">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div className="inline-flex items-center gap-2 rounded-full bg-primary/10 px-3 py-1 text-xs font-bold text-primary">
                                    <ShieldCheck className="size-3.5" />
                                    TINDAKAN DIPERLUKAN
                                </div>
                                <h2 className="mt-3 text-lg font-bold">
                                    {permissions.reviewRole === 'kaprodi' ? 'Persetujuan Ketua Program Studi' : 'Verifikasi Dosen Pembimbing Akademik'}
                                </h2>
                                <p className="mt-1 max-w-3xl text-sm leading-6 text-muted-foreground">
                                    Periksa identitas pemohon, keterangan, dan seluruh lampiran terlebih dahulu. Setelah itu pilih satu keputusan di bawah ini.
                                </p>
                            </div>
                            <span className="inline-flex w-fit items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-800 dark:text-amber-200">
                                Menunggu tindakan Anda
                            </span>
                        </div>

                        <form onSubmit={submitReview} className="mt-5 space-y-4">
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-semibold">Pilih keputusan</legend>
                                <div className="grid gap-2 md:grid-cols-3">
                                    <button
                                        type="button"
                                        aria-pressed={reviewForm.data.keputusan === 'setuju'}
                                        onClick={() => { reviewForm.setData('keputusan', 'setuju'); reviewForm.clearErrors('catatan'); }}
                                        className={`flex min-h-16 items-center gap-3 rounded-xl border p-3 text-left transition-colors ${reviewForm.data.keputusan === 'setuju' ? 'border-emerald-600 bg-emerald-600/10 ring-2 ring-emerald-600/20' : 'border-border bg-card hover:border-emerald-600/50'}`}
                                    >
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-700 dark:text-emerald-300"><Check className="size-5" /></span>
                                        <span><span className="block text-sm font-bold">Setujui</span><span className="block text-xs text-muted-foreground">{permissions.reviewRole === 'kaprodi' ? 'Teruskan ke staf akademik' : 'Teruskan ke Kaprodi'}</span></span>
                                    </button>
                                    <button
                                        type="button"
                                        aria-pressed={reviewForm.data.keputusan === 'revisi'}
                                        onClick={() => reviewForm.setData('keputusan', 'revisi')}
                                        className={`flex min-h-16 items-center gap-3 rounded-xl border p-3 text-left transition-colors ${reviewForm.data.keputusan === 'revisi' ? 'border-orange-600 bg-orange-600/10 ring-2 ring-orange-600/20' : 'border-border bg-card hover:border-orange-600/50'}`}
                                    >
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-orange-600/10 text-orange-700 dark:text-orange-300"><RotateCcw className="size-5" /></span>
                                        <span><span className="block text-sm font-bold">Minta Revisi</span><span className="block text-xs text-muted-foreground">Kembalikan kepada mahasiswa</span></span>
                                    </button>
                                    <button
                                        type="button"
                                        aria-pressed={reviewForm.data.keputusan === 'tolak'}
                                        onClick={() => reviewForm.setData('keputusan', 'tolak')}
                                        className={`flex min-h-16 items-center gap-3 rounded-xl border p-3 text-left transition-colors ${reviewForm.data.keputusan === 'tolak' ? 'border-rose-600 bg-rose-600/10 ring-2 ring-rose-600/20' : 'border-border bg-card hover:border-rose-600/50'}`}
                                    >
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-rose-600/10 text-rose-700 dark:text-rose-300"><XCircle className="size-5" /></span>
                                        <span><span className="block text-sm font-bold">Tolak</span><span className="block text-xs text-muted-foreground">Akhiri proses pengajuan</span></span>
                                    </button>
                                </div>
                            </fieldset>

                            <div>
                                <label className="mb-2 block text-sm font-semibold" htmlFor="catatan">
                                    Catatan verifikator {reviewForm.data.keputusan !== 'setuju' && <span className="text-destructive">(wajib)</span>}
                                </label>
                                <textarea
                                    id="catatan"
                                    value={reviewForm.data.catatan}
                                    onChange={(event) => { reviewForm.setData('catatan', event.target.value); if (event.target.value.trim()) reviewForm.clearErrors('catatan'); }}
                                    required={reviewForm.data.keputusan !== 'setuju'}
                                    maxLength={3000}
                                    rows={3}
                                    className="w-full rounded-xl border border-input bg-background px-3 py-2.5 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15"
                                    placeholder={reviewForm.data.keputusan === 'setuju' ? 'Catatan tambahan (opsional), misalnya kelengkapan berkas telah diperiksa.' : 'Jelaskan secara spesifik alasan revisi atau penolakan agar mahasiswa mengetahui tindak lanjutnya.'}
                                />
                                <div className="mt-1 flex items-center justify-between gap-3">
                                    {reviewForm.errors.catatan ? <p className="text-xs text-destructive">{reviewForm.errors.catatan}</p> : <p className="text-xs text-muted-foreground">Maksimal 3.000 karakter.</p>}
                                    <span className="shrink-0 text-xs text-muted-foreground">{reviewForm.data.catatan.length}/3000</span>
                                </div>
                            </div>

                            {reviewForm.errors.keputusan && <p className="text-xs text-destructive">{reviewForm.errors.keputusan}</p>}
                            <div className="flex flex-col gap-3 border-t border-primary/15 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-xs leading-5 text-muted-foreground">
                                    {reviewForm.data.keputusan === 'setuju'
                                        ? `Setelah disetujui, pengajuan akan masuk ke tahap ${permissions.reviewRole === 'kaprodi' ? 'pemrosesan staf akademik' : 'persetujuan Kaprodi'}.`
                                        : reviewForm.data.keputusan === 'revisi'
                                            ? 'Mahasiswa akan menerima status revisi dan wajib memperbaiki pengajuannya.'
                                            : 'Pengajuan akan berubah menjadi ditolak. Keputusan ini harus disertai alasan.'}
                                </p>
                                <Button type="submit" disabled={reviewForm.processing} className="w-full rounded-xl sm:w-auto">
                                    {reviewForm.processing ? <LoaderCircle className="size-4 animate-spin" /> : <ShieldCheck className="size-4" />}
                                    {reviewForm.processing ? 'Menyimpan keputusan...' : 'Konfirmasi Keputusan'}
                                </Button>
                            </div>
                        </form>
                    </section>
                )}

                {permissions.isReviewer && !permissions.canReview && (
                    <section className="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-5">
                        <div className="flex items-start gap-3">
                            <Info className="mt-0.5 size-5 shrink-0 text-amber-700 dark:text-amber-300" />
                            <div>
                                <h2 className="font-semibold">Belum ada tindakan yang dapat dilakukan</h2>
                                <p className="mt-1 text-sm leading-6 text-muted-foreground">{permissions.reviewMessage ?? 'Pengajuan belum memasuki tahap yang menjadi kewenangan akun Anda.'}</p>
                            </div>
                        </div>
                    </section>
                )}

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(280px,0.8fr)]">
                    <div className="space-y-6">
                        <section className="rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6">
                            <div className="flex items-center gap-2">
                                <FileText className="size-5 text-primary" />
                                <h2 className="font-semibold">Informasi Pengajuan</h2>
                            </div>
                            <dl className="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                                <div><dt className="text-xs text-muted-foreground">Nomor Pengajuan</dt><dd className="mt-1 break-all font-mono text-sm font-semibold">{pengajuan.nomor_pengajuan}</dd></div>
                                <div><dt className="text-xs text-muted-foreground">Tanggal Pengajuan</dt><dd className="mt-1 text-sm font-medium">{formatDate(pengajuan.tanggal_pengajuan ?? pengajuan.created_at)}</dd></div>
                                <div><dt className="text-xs text-muted-foreground">Jenis Layanan</dt><dd className="mt-1 text-sm font-medium">{pengajuan.jenis_layanan?.nama ?? '—'}</dd></div>
                                <div><dt className="text-xs text-muted-foreground">Tanggal Selesai</dt><dd className="mt-1 text-sm font-medium">{formatDate(pengajuan.tanggal_selesai)}</dd></div>
                                <div className="sm:col-span-2"><dt className="text-xs text-muted-foreground">Keterangan Pemohon</dt><dd className="mt-1 whitespace-pre-wrap text-sm leading-6">{pengajuan.keterangan || 'Tidak ada keterangan tambahan.'}</dd></div>
                            </dl>
                        </section>

                        <section className="rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6">
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-2"><FileCheck2 className="size-5 text-primary" /><h2 className="font-semibold">Dokumen</h2></div>
                                <span className="text-xs text-muted-foreground">{documents.length} file</span>
                            </div>
                            <div className="mt-4 space-y-3">
                                {attachments.length > 0 ? attachments.map((document) => (
                                    <div key={document.id} className="flex flex-col gap-3 rounded-xl border border-border p-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex min-w-0 items-center gap-3">
                                            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><FileText className="size-5" /></div>
                                            <div className="min-w-0"><p className="truncate text-sm font-semibold">{document.nama_file}</p><p className="text-xs text-muted-foreground">Lampiran · {formatSize(document.ukuran_file)} · {formatDate(document.created_at)}</p></div>
                                        </div>
                                        <a href={`/pengajuan/${pengajuan.id}/dokumen/${document.id}`} className="inline-flex shrink-0 items-center justify-center rounded-lg border border-border px-3 py-2 text-xs font-semibold hover:bg-muted"><Download className="mr-2 size-3.5" /> Unduh File</a>
                                    </div>
                                )) : <p className="rounded-xl border border-dashed border-border p-5 text-center text-sm text-muted-foreground">Belum ada lampiran yang tersimpan.</p>}
                                {resultDocuments.length > 0 && <div className="pt-3"><p className="mb-3 text-xs font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Dokumen Hasil</p>{resultDocuments.map((document) => (
                                    <div key={document.id} className="flex flex-col gap-3 rounded-xl border border-emerald-500/25 bg-emerald-500/5 p-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex min-w-0 items-center gap-3"><div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><FileCheck2 className="size-5" /></div><div className="min-w-0"><p className="truncate text-sm font-semibold">{document.nama_file}</p><p className="text-xs text-muted-foreground">PDF hasil · {formatSize(document.ukuran_file)}</p></div></div>
                                        <a href={`/pengajuan/${pengajuan.id}/dokumen/${document.id}`} className="inline-flex shrink-0 items-center justify-center rounded-lg border border-emerald-500/30 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-500/10 dark:text-emerald-300"><Download className="mr-2 size-3.5" /> Unduh Hasil</a>
                                    </div>
                                ))}</div>}
                            </div>
                            <p className="mt-4 flex items-start gap-2 text-xs text-muted-foreground"><LockKeyhole className="mt-0.5 size-3.5 shrink-0" /> File disimpan pada penyimpanan privat dan hanya dapat diakses oleh pengguna yang memiliki hak atas pengajuan ini.</p>
                        </section>

                        <section className="rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6">
                            <div className="flex items-center gap-2"><History className="size-5 text-primary" /><h2 className="font-semibold">Riwayat Aktivitas</h2></div>
                            <ol className="mt-5 space-y-4">
                                {(pengajuan.riwayat_status ?? []).length > 0 ? (pengajuan.riwayat_status ?? []).map((entry) => (
                                    <li key={entry.id} className="relative flex gap-3">
                                        <span className="mt-1 flex size-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"><CheckCircle2 className="size-4" /></span>
                                        <div className="min-w-0 flex-1 border-b border-border/70 pb-4 last:border-0">
                                            <p className="text-sm font-semibold">{entry.status_baru?.nama ?? 'Status diperbarui'}</p>
                                            <p className="mt-0.5 text-xs text-muted-foreground">{entry.pengubah?.name ?? 'Sistem'} · {formatDate(entry.created_at, true)}</p>
                                            {entry.catatan && <p className="mt-2 whitespace-pre-wrap rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">{entry.catatan}</p>}
                                        </div>
                                    </li>
                                )) : <li className="text-sm text-muted-foreground">Belum ada riwayat status yang tercatat.</li>}
                            </ol>
                        </section>

                        <section className="rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6">
                            <div className="flex items-center gap-2"><ShieldCheck className="size-5 text-primary" /><h2 className="font-semibold">Catatan Verifikasi</h2></div>
                            <div className="mt-4 space-y-3">
                                {(pengajuan.persetujuan ?? []).length > 0 ? pengajuan.persetujuan?.map((approval) => (
                                    <article key={approval.id} className="rounded-xl border border-border p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2"><div><p className="text-sm font-semibold">{approval.approver?.name ?? 'Petugas verifikasi'}</p><p className="text-xs text-muted-foreground">{formatDate(approval.tanggal_keputusan, true)}</p></div><span className={`rounded-full border px-2.5 py-1 text-xs font-semibold ${approval.keputusan === 'setuju' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700' : approval.keputusan === 'tolak' ? 'border-rose-500/30 bg-rose-500/10 text-rose-700' : 'border-orange-500/30 bg-orange-500/10 text-orange-700'}`}>{approval.keputusan === 'setuju' ? 'Disetujui' : approval.keputusan === 'tolak' ? 'Ditolak' : 'Perlu Revisi'}</span></div>
                                        <p className="mt-2 text-xs text-muted-foreground">Tahap setelah keputusan: <span className="font-semibold text-foreground">{approval.status_pengajuan?.nama ?? 'Status belum tersedia'}</span></p>
                                        {approval.catatan && <p className="mt-3 whitespace-pre-wrap text-sm leading-6 text-muted-foreground">{approval.catatan}</p>}
                                    </article>
                                )) : <p className="text-sm text-muted-foreground">Belum ada catatan verifikator.</p>}
                            </div>
                        </section>
                    </div>

                    <aside className="space-y-6">
                        <section className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                            <div className="flex items-center gap-2"><GraduationCap className="size-5 text-primary" /><h2 className="font-semibold">Data Pemohon</h2></div>
                            <div className="mt-4 flex items-center gap-3"><div className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary"><UserRound className="size-5" /></div><div className="min-w-0"><p className="truncate text-sm font-semibold">{pengajuan.pemohon?.name ?? '—'}</p><p className="truncate text-xs text-muted-foreground">{pengajuan.pemohon?.email ?? '—'}</p></div></div>
                            <dl className="mt-4 space-y-3 border-t border-border pt-4"><div><dt className="text-xs text-muted-foreground">NPM / Nomor Induk</dt><dd className="mt-1 font-mono text-sm font-semibold">{studentNpm}</dd></div><div><dt className="text-xs text-muted-foreground">Dosen PA</dt><dd className="mt-1 text-sm font-medium">{pengajuan.pemohon?.dosen_pa?.name ?? 'Belum ditetapkan'}</dd></div></dl>
                        </section>

                        {permissions.canProcess && (
                            <section className="rounded-2xl border border-sky-500/25 bg-sky-500/5 p-5">
                                <h2 className="font-semibold">Pemrosesan Administrasi</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Mulai proses administratif untuk pengajuan yang sudah disetujui Kaprodi.</p>
                                <Button className="mt-4 w-full rounded-lg" onClick={() => router.post(`/pengajuan/${pengajuan.id}/proses`, {}, { preserveScroll: true })}><ArrowRight className="mr-2 size-4" /> Mulai Proses</Button>
                            </section>
                        )}

                        {permissions.canComplete && (
                            <section className="rounded-2xl border border-emerald-500/25 bg-emerald-500/5 p-5">
                                <h2 className="font-semibold">Terbitkan Dokumen Hasil</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Unggah PDF final yang sudah diperiksa dan disahkan sesuai prosedur universitas.</p>
                                <form onSubmit={submitCompletion} className="mt-4 space-y-3">
                                    <label htmlFor="dokumen_hasil" className="block text-xs font-semibold">File hasil (PDF, maksimal 10 MB)</label>
                                    <input id="dokumen_hasil" type="file" accept="application/pdf,.pdf" required onChange={(event) => completeForm.setData('dokumen_hasil', event.target.files?.[0] ?? null)} className="block w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-2 file:font-semibold file:text-white" />
                                    {completeForm.errors.dokumen_hasil && <p className="text-xs text-destructive">{completeForm.errors.dokumen_hasil}</p>}
                                    <label htmlFor="catatan_hasil" className="block text-xs font-semibold">Catatan (opsional)</label>
                                    <textarea id="catatan_hasil" rows={3} value={completeForm.data.catatan} onChange={(event) => completeForm.setData('catatan', event.target.value)} className="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm" placeholder="Catatan penerbitan dokumen..." />
                                    <Button type="submit" disabled={completeForm.processing} className="w-full rounded-lg bg-emerald-700 hover:bg-emerald-800">{completeForm.processing ? <LoaderCircle className="mr-2 size-4 animate-spin" /> : <FileCheck2 className="mr-2 size-4" />}Selesaikan Pengajuan</Button>
                                </form>
                            </section>
                        )}

                        {permissions.canResubmit && (
                            <section className="rounded-2xl border border-orange-500/30 bg-orange-500/5 p-5">
                                <h2 className="font-semibold">Perbaiki Pengajuan</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Perbarui keterangan atau unggah dokumen yang sudah diperbaiki, lalu kirim kembali.</p>
                                <form onSubmit={submitResubmission} className="mt-4 space-y-3">
                                    <label className="block text-xs font-semibold" htmlFor="keterangan_revisi">Keterangan terbaru</label>
                                    <textarea id="keterangan_revisi" rows={3} value={resubmitForm.data.keterangan} onChange={(event) => resubmitForm.setData('keterangan', event.target.value)} maxLength={3000} className="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm" />
                                    <label className="block text-xs font-semibold" htmlFor="dokumen_revisi">Lampiran tambahan (opsional)</label>
                                    <input id="dokumen_revisi" type="file" multiple accept=".pdf,.jpg,.jpeg,.png" onChange={(event) => resubmitForm.setData('dokumen', Array.from(event.target.files ?? []))} className="block w-full text-xs" />
                                    {resubmitForm.errors.dokumen && <p className="text-xs text-destructive">{resubmitForm.errors.dokumen}</p>}
                                    <Button type="submit" disabled={resubmitForm.processing} className="w-full rounded-lg">{resubmitForm.processing ? <LoaderCircle className="mr-2 size-4 animate-spin" /> : <ArrowRight className="mr-2 size-4" />}Kirim Ulang</Button>
                                </form>
                            </section>
                        )}

                        <div className="rounded-2xl border border-border bg-muted/40 p-4">
                            <div className="flex items-center gap-2 text-sm font-semibold"><LockKeyhole className="size-4" /> Akses Terbatas</div>
                            <p className="mt-1 text-xs leading-5 text-muted-foreground">Data dan dokumen hanya ditampilkan kepada pemohon, Dosen PA terkait, Kaprodi, dan petugas berwenang.</p>
                        </div>
                    </aside>
                </div>
            </main>
        </>
    );
}

Show.layout = { breadcrumbs };
