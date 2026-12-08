import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    FilePlus,
    FileText,
    RotateCcw,
    Search,
    Sparkles,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { BreadcrumbItem, PengajuanItem, PengajuanPagination } from '@/types';

interface Props {
    pengajuans?: PengajuanItem[] | PengajuanPagination;
    role?: string;
    filters?: { search?: string; status?: FilterStatus };
    programScopeConfigured?: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Pengajuan',
        href: '/pengajuan',
    },
];

type FilterStatus = 'all' | 'menunggu' | 'selesai' | 'ditolak';

export default function Index({ pengajuans = [], role = 'mahasiswa', filters = {}, programScopeConfigured = true }: Props) {
    const records = Array.isArray(pengajuans) ? pengajuans : pengajuans.data;
    const totalCount = Array.isArray(pengajuans) ? pengajuans.length : pengajuans.total;
    const pageLinks = Array.isArray(pengajuans) ? [] : pengajuans.links;
    const rangeStart = Array.isArray(pengajuans) ? (records.length ? 1 : 0) : pengajuans.from;
    const rangeEnd = Array.isArray(pengajuans) ? records.length : pengajuans.to;
    const [searchTerm, setSearchTerm] = useState(filters.search ?? '');
    const [activeFilter, setActiveFilter] = useState<FilterStatus>(filters.status ?? 'all');

    useEffect(() => {
        const normalizedSearch = searchTerm.trim();
        if (normalizedSearch === (filters.search ?? '') && activeFilter === (filters.status ?? 'all')) return;

        const timeout = window.setTimeout(() => {
            router.get('/pengajuan', {
                search: normalizedSearch || undefined,
                status: activeFilter === 'all' ? undefined : activeFilter,
            }, { preserveState: true, preserveScroll: true, replace: true });
        }, 350);

        return () => window.clearTimeout(timeout);
    }, [searchTerm, activeFilter, filters.search, filters.status]);

    const filtered = useMemo(() => records, [records]);

    const getStatusBadge = (statusName?: string, statusCode?: string) => {
        const toneByCode: Record<string, string> = {
            selesai: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            ditolak: 'border-rose-500/25 bg-rose-500/10 text-rose-600 dark:text-rose-400',
            revisi: 'border-orange-500/25 bg-orange-500/10 text-orange-700 dark:text-orange-300',
            diverifikasi_pa: 'border-violet-500/25 bg-violet-500/10 text-violet-700 dark:text-violet-300',
            disetujui_kaprodi: 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-300',
        };
        const tone = toneByCode[statusCode ?? '']
            ?? 'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400';
        const dotTone = statusCode === 'selesai' ? 'bg-emerald-500'
            : statusCode === 'ditolak' ? 'bg-rose-500'
            : statusCode === 'revisi' ? 'bg-orange-500'
            : statusCode === 'diverifikasi_pa' ? 'bg-violet-500'
            : statusCode === 'disetujui_kaprodi' ? 'bg-sky-500'
            : 'bg-amber-500';

        return (
            <span className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${tone}`}>
                <span className={`size-1.5 rounded-full ${dotTone}`} />
                {statusName ?? 'Menunggu Verifikasi'}
            </span>
        );
    };

    return (
        <>
            <Head title="Daftar Pengajuan Akademik" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6 max-w-7xl mx-auto w-full">
                {/* Header dengan badge & aksi per-role */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <span className="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary">
                                <Sparkles className="size-3" />
                                {role === 'mahasiswa' ? 'Portal Pelayanan Digital Mahasiswa'
                                    : role === 'dosen_pa' ? 'Panel Verifikasi Dosen PA'
                                    : role === 'kaprodi' ? 'Panel Validasi Kaprodi'
                                    : 'Panel Tata Usaha Akademik'}
                            </span>
                        </div>
                        <h1 className="text-2xl font-black tracking-tight text-foreground sm:text-3xl">
                            {role === 'mahasiswa' ? 'Daftar Pengajuan Saya'
                                : role === 'dosen_pa' ? 'Pengajuan Bimbingan Mahasiswa'
                                : role === 'kaprodi' ? 'Seluruh Pengajuan Program Studi'
                                : 'Antrean Pengajuan — Staff Akademik'}
                        </h1>
                        <p className="text-sm text-muted-foreground mt-0.5">
                            {role === 'mahasiswa'
                                ? 'Pantau dan kelola progres verifikasi seluruh permohonan surat akademik Anda.'
                                : role === 'dosen_pa'
                                ? 'Tinjau dan verifikasi berkas permohonan dari mahasiswa bimbingan Anda.'
                                : role === 'kaprodi'
                                ? 'Validasi dan berikan pengesahan resmi atas permohonan layanan akademik prodi.'
                                : 'Proses, cetak, dan terbitkan surat resmi permohonan layanan yang telah disahkan.'}
                        </p>
                    </div>
                    {role === 'mahasiswa' && (
                        <div>
                            <a
                                href="/pengajuan/create"
                                className="inline-flex h-10 items-center justify-center gap-2 rounded-2xl bg-primary px-6 text-sm font-bold text-primary-foreground shadow-xs shadow-primary/25 transition-all hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 active:scale-[0.97]"
                            >
                                <FilePlus className="size-4" />
                                + Buat Pengajuan Baru
                            </a>
                        </div>
                    )}
                </div>

                {(role === 'kaprodi' || role === 'dosen_pa') && !programScopeConfigured && (
                    <div role="alert" className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-800 dark:text-amber-200">
                        Akun {role === 'kaprodi' ? 'Kaprodi' : 'Dosen PA'} belum dihubungkan dengan Program Studi. Daftar pengajuan dikunci sampai administrator menetapkan Program Studi dan memvalidasi penugasan akademik akun ini.
                    </div>
                )}

                {/* Filter Tabs & Search Bar */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    {/* Interactive Filter Pills */}
                    <div className="flex flex-wrap items-center gap-1.5 rounded-2xl border border-border bg-card p-1.5 shadow-2xs">
                        <button
                            type="button"
                            onClick={() => setActiveFilter('all')}
                            className={`click-bounce rounded-xl px-3.5 py-2 text-xs font-bold transition-all cursor-pointer ${
                                activeFilter === 'all'
                                    ? 'bg-primary text-primary-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                            }`}
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveFilter('menunggu')}
                            className={`click-bounce rounded-xl px-3.5 py-2 text-xs font-bold transition-all cursor-pointer ${
                                activeFilter === 'menunggu'
                                    ? 'bg-amber-500 text-white shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                            }`}
                        >
                            Menunggu Verifikasi
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveFilter('selesai')}
                            className={`click-bounce rounded-xl px-3.5 py-2 text-xs font-bold transition-all cursor-pointer ${
                                activeFilter === 'selesai'
                                    ? 'bg-emerald-600 text-white shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                            }`}
                        >
                            Selesai
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveFilter('ditolak')}
                            className={`click-bounce rounded-xl px-3.5 py-2 text-xs font-bold transition-all cursor-pointer ${
                                activeFilter === 'ditolak'
                                    ? 'bg-rose-600 text-white shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                            }`}
                        >
                            Ditolak / Revisi
                        </button>
                    </div>

                    {/* Search Input dengan Clear Button & NPM Searchable */}
                    <div className="relative w-full sm:max-w-xs">
                        <Search className="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            placeholder="Cari no. pengajuan, nama, NPM..."
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            className="rounded-2xl pl-10 pr-9 transition-all focus:ring-4 focus:ring-primary/10 bg-card"
                        />
                        {searchTerm && (
                            <button
                                type="button"
                                onClick={() => setSearchTerm('')}
                                className="click-bounce absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground p-0.5"
                            >
                                <X className="size-4" />
                            </button>
                        )}
                    </div>
                </div>

                {/* Table Container dengan Desain Modern */}
                <div className="overflow-hidden rounded-3xl border border-border bg-card shadow-xs">
                    {filtered.length === 0 ? (
                        <div className="flex flex-col items-center justify-center p-16 text-center">
                            <div className="flex size-16 items-center justify-center rounded-2xl bg-primary/10 text-primary shadow-2xs">
                                <FileText className="size-8" />
                            </div>
                            <h3 className="mt-4 text-base font-bold text-foreground">
                                {searchTerm || activeFilter !== 'all'
                                    ? 'Tidak ada pengajuan yang sesuai'
                                    : 'Belum ada data pengajuan'}
                            </h3>
                            <p className="mt-1 text-xs text-muted-foreground max-w-sm">
                                {searchTerm || activeFilter !== 'all'
                                    ? 'Coba ganti filter status atau periksa kembali kata kunci pencarian Anda.'
                                    : 'Anda belum memiliki permohonan layanan akademik yang tersimpan dalam sistem.'}
                            </p>
                            <div className="mt-6 flex items-center gap-3">
                                {(searchTerm || activeFilter !== 'all') && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            setSearchTerm('');
                                            setActiveFilter('all');
                                        }}
                                        className="click-bounce rounded-xl"
                                    >
                                        <RotateCcw className="mr-1.5 size-3.5" />
                                        Reset Filter
                                    </Button>
                                )}
                                {role === 'mahasiswa' && (
                                    <a
                                        href="/pengajuan/create"
                                        className="inline-flex h-8 items-center justify-center gap-1.5 rounded-xl bg-primary px-3 text-xs font-semibold text-primary-foreground shadow-xs transition-all hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 active:scale-[0.97]"
                                    >
                                        <FilePlus className="size-3.5" />
                                        Buat Pengajuan Baru
                                    </a>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-border text-sm">
                                <thead className="bg-muted/30 text-xs font-bold uppercase tracking-wider text-muted-foreground">
                                    <tr>
                                        <th className="px-6 py-4 text-left">
                                            No. Pengajuan
                                        </th>
                                        <th className="px-6 py-4 text-left">
                                            Pemohon & NPM
                                        </th>
                                        <th className="px-6 py-4 text-left">
                                            Jenis Layanan
                                        </th>
                                        <th className="px-6 py-4 text-left">
                                            Status Terkini
                                        </th>
                                        <th className="px-6 py-4 text-right">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border/80">
                                    {filtered.map((item) => {
                                        const npm = item.pemohon?.nomor_induk ?? item.pemohon?.nim ?? '-';
                                        return (
                                            <tr
                                                key={item.id}
                                                onClick={() => router.visit(`/pengajuan/${item.id}`)}
                                                className="group hover:bg-primary/5 transition-all duration-150 cursor-pointer"
                                            >
                                                <td className="px-6 py-4 font-mono font-bold whitespace-nowrap text-primary group-hover:underline">
                                                    {item.nomor_pengajuan}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-foreground">
                                                    <div className="font-bold">{item.pemohon?.name ?? '-'}</div>
                                                    <div className="flex items-center gap-2 mt-0.5 text-xs text-muted-foreground">
                                                        <span className="font-mono font-bold text-primary bg-primary/10 px-2 py-0.5 rounded-md text-[11px] border border-primary/15">
                                                            NPM: {npm}
                                                        </span>
                                                        {item.pemohon?.email && (
                                                            <>
                                                                <span>•</span>
                                                                <span className="text-muted-foreground truncate max-w-[150px]">{item.pemohon.email}</span>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-foreground">
                                                    <span className="font-medium">{item.jenis_layanan?.nama ?? '-'}</span>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    {getStatusBadge(item.status?.nama, item.status?.kode)}
                                                </td>
                                                <td className="px-6 py-4 text-right whitespace-nowrap">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        className="click-bounce font-bold text-primary hover:bg-primary hover:text-primary-foreground rounded-xl transition-all"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            router.visit(`/pengajuan/${item.id}`);
                                                        }}
                                                    >
                                                        Detail
                                                        <ArrowRight className="ml-1 size-3.5 group-hover:translate-x-1 transition-transform" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                {pageLinks.length > 0 && (
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-xs text-muted-foreground">
                            Menampilkan {rangeStart ?? 0}–{rangeEnd ?? 0} dari {totalCount} pengajuan
                            {filtered.length !== records.length ? ` · ${filtered.length} cocok di halaman ini` : ''}
                        </p>
                        <nav aria-label="Navigasi halaman pengajuan" className="flex flex-wrap items-center gap-1.5">
                            {pageLinks.map((page, index) => {
                                const label = page.label
                                    .replace('&laquo;', '‹')
                                    .replace('&raquo;', '›')
                                    .replace('Previous', 'Sebelumnya')
                                    .replace('Next', 'Berikutnya');

                                return page.url ? (
                                    <Link
                                        key={`${page.label}-${index}`}
                                        href={page.url}
                                        preserveScroll
                                        className={`rounded-xl border px-3 py-2 text-xs font-semibold transition-colors ${
                                            page.active
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'border-border bg-card text-muted-foreground hover:bg-muted hover:text-foreground'
                                        }`}
                                    >
                                        {label}
                                    </Link>
                                ) : (
                                    <span key={`${page.label}-${index}`} className="rounded-xl border border-border/60 px-3 py-2 text-xs text-muted-foreground/50">
                                        {label}
                                    </span>
                                );
                            })}
                        </nav>
                    </div>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs,
};
